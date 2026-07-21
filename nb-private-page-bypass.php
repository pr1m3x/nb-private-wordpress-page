<?php
/**
 * Plugin Name: NB Private Page Bypass
 * Description: Protects one configured WordPress page behind a signed bypass cookie.
 * Version: 1.1.0-beta.1
 * Author: Northbridge
 * Requires at least: 6.0
 * Requires PHP: 8.1
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: nb-private-page-bypass
 */

defined( 'ABSPATH' ) || exit;

final class NB_Private_Page_Bypass {
	private const DEFAULT_PROTECTED_SLUG = 'private-information';
	private const DEFAULT_ACCESS_ENDPOINT = 'private-access';
	private const DEFAULT_LOGOUT_ENDPOINT = 'private-access-logout';
	private const QUERY_VAR = 'nb_private_access_action';
	private const DEFAULT_COOKIE_NAME = 'nb_private_access';
	private const OPTION_PAGE_SLUG = 'nb_private_page_bypass_page_slug';
	private const DEFAULT_COOKIE_TTL = 2592000; // 30 days.
	private const MIN_COOKIE_TTL = 300; // 5 minutes.
	private const MAX_COOKIE_TTL = 31536000; // 365 days.
	private const COOKIE_VERSION = 'v1';
	private const RATE_LIMIT_WINDOW = 600; // 10 minutes.
	private const RATE_LIMIT_MAX_FAILURES = 20;
	private const KEY_CONSTANT = 'NB_PRIVATE_ACCESS_KEY';
	private const PAGE_SLUG_CONSTANT = 'NB_PRIVATE_PAGE_SLUG';
	private const ACCESS_ENDPOINT_CONSTANT = 'NB_PRIVATE_ACCESS_ENDPOINT';
	private const LOGOUT_ENDPOINT_CONSTANT = 'NB_PRIVATE_LOGOUT_ENDPOINT';
	private const COOKIE_NAME_CONSTANT = 'NB_PRIVATE_ACCESS_COOKIE_NAME';
	private const COOKIE_TTL_CONSTANT = 'NB_PRIVATE_COOKIE_TTL';
	private const RATE_LIMIT_DISABLED_CONSTANT = 'NB_PRIVATE_DISABLE_RATE_LIMIT';

	private static ?self $instance = null;
	private ?int $protected_page_id = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'add_rewrite_rules' ) );
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
		add_action( 'template_redirect', array( $this, 'handle_endpoints' ), 0 );
		add_action( 'template_redirect', array( $this, 'protect_page' ), 1 );
		add_action( 'send_headers', array( $this, 'send_private_headers' ) );
		add_action( 'wp_head', array( $this, 'print_robots_meta' ), 1 );
		add_action( 'admin_notices', array( $this, 'print_admin_notices' ) );

		add_filter( 'wp_sitemaps_posts_query_args', array( $this, 'exclude_from_wp_sitemap' ), 10, 2 );
		add_action( 'pre_get_posts', array( $this, 'exclude_from_search' ) );
		add_filter( 'get_pages', array( $this, 'exclude_from_page_lists' ), 10, 2 );
		add_filter( 'wp_list_pages_excludes', array( $this, 'exclude_from_wp_list_pages' ) );
		add_filter( 'wp_dropdown_pages', array( $this, 'exclude_from_page_dropdown_html' ) );

		add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', array( $this, 'exclude_from_yoast_sitemap' ) );
		add_filter( 'rank_math/sitemap/exclude_post', array( $this, 'exclude_from_rank_math_sitemap' ), 10, 2 );
		add_filter( 'rank_math/sitemap/entry', array( $this, 'exclude_from_rank_math_sitemap_entry' ), 10, 3 );
		add_filter( 'rest_pre_dispatch', array( $this, 'protect_rest_requests' ), 10, 3 );
		add_filter( 'rest_page_query', array( $this, 'exclude_from_rest_page_query' ), 10, 2 );
		add_filter( 'rest_post_dispatch', array( $this, 'filter_rest_response' ), 10, 3 );
		add_filter( 'oembed_response_data', array( $this, 'filter_oembed_response_data' ), 10, 4 );
		add_filter( 'pre_oembed_result', array( $this, 'filter_pre_oembed_result' ), 10, 3 );
		add_filter( 'wpseo_canonical', array( $this, 'remove_seo_canonical' ) );
		add_filter( 'rank_math/frontend/canonical', array( $this, 'remove_seo_canonical' ) );
	}

	public static function activate(): void {
		self::instance()->add_rewrite_rules();
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	public function add_rewrite_rules(): void {
		add_rewrite_tag( '%' . self::QUERY_VAR . '%', '([^&]+)' );
		add_rewrite_rule(
			'^' . preg_quote( $this->get_access_endpoint(), '/' ) . '/?$',
			'index.php?' . self::QUERY_VAR . '=access',
			'top'
		);
		add_rewrite_rule(
			'^' . preg_quote( $this->get_logout_endpoint(), '/' ) . '/?$',
			'index.php?' . self::QUERY_VAR . '=logout',
			'top'
		);
	}

	/**
	 * @param string[] $vars Query vars.
	 * @return string[]
	 */
	public function add_query_vars( array $vars ): array {
		$vars[] = self::QUERY_VAR;

		return $vars;
	}

	public function add_settings_page(): void {
		add_options_page(
			__( 'NB Private Page Bypass', 'nb-private-page-bypass' ),
			__( 'NB Private Page', 'nb-private-page-bypass' ),
			'manage_options',
			'nb-private-page-bypass',
			array( $this, 'render_settings_page' )
		);
	}

	public function register_settings(): void {
		register_setting(
			'nb_private_page_bypass',
			self::OPTION_PAGE_SLUG,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_page_slug' ),
				'default'           => self::DEFAULT_PROTECTED_SLUG,
			)
		);

		add_settings_section(
			'nb_private_page_bypass_main',
			__( 'Protected Page', 'nb-private-page-bypass' ),
			array( $this, 'render_settings_section' ),
			'nb-private-page-bypass'
		);

		add_settings_field(
			self::OPTION_PAGE_SLUG,
			__( 'Page slug', 'nb-private-page-bypass' ),
			array( $this, 'render_page_slug_field' ),
			'nb-private-page-bypass',
			'nb_private_page_bypass_main'
		);
	}

	/**
	 * @param mixed $value Submitted option value.
	 */
	public function sanitize_page_slug( $value ): string {
		$slug = is_scalar( $value ) ? sanitize_title( (string) $value ) : '';

		return '' !== $slug ? $slug : self::DEFAULT_PROTECTED_SLUG;
	}

	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'nb-private-page-bypass' ) );
		}

		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'NB Private Page Bypass', 'nb-private-page-bypass' ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'nb_private_page_bypass' );
				do_settings_sections( 'nb-private-page-bypass' );
				submit_button(
					__( 'Save Settings', 'nb-private-page-bypass' ),
					'primary',
					'submit',
					true,
					$this->is_page_slug_locked_by_config() ? array( 'disabled' => 'disabled' ) : array()
				);
				?>
			</form>
			<?php $this->render_diagnostics_panel(); ?>
		</div>
		<?php
	}

	public function render_settings_section(): void {
		echo '<p>' . esc_html__( 'Choose the WordPress Page slug that should be hidden behind the bypass URL.', 'nb-private-page-bypass' ) . '</p>';

		if ( ! $this->has_configured_secret() ) {
			echo '<p><strong>' . esc_html__( 'NB_PRIVATE_ACCESS_KEY is not configured in wp-config.php. The bypass URL will fail closed with a 404 until the key is added.', 'nb-private-page-bypass' ) . '</strong></p>';
		}

		if ( $this->is_page_slug_locked_by_config() ) {
			echo '<p><strong>' . esc_html__( 'The page slug is currently locked by NB_PRIVATE_PAGE_SLUG in wp-config.php. Remove that constant to manage the slug from this settings page.', 'nb-private-page-bypass' ) . '</strong></p>';
		}
	}

	public function render_page_slug_field(): void {
		$locked = $this->is_page_slug_locked_by_config();
		$slug   = $this->get_protected_slug();

		printf(
			'<input type="text" id="%1$s" name="%1$s" value="%2$s" class="regular-text" %3$s>',
			esc_attr( self::OPTION_PAGE_SLUG ),
			esc_attr( $slug ),
			disabled( $locked, true, false )
		);

		echo '<p class="description">' . esc_html__( 'Enter only the slug, for example: private-information. Do not enter the full URL.', 'nb-private-page-bypass' ) . '</p>';
	}

	public function print_admin_notices(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( null === $screen || 'settings_page_nb-private-page-bypass' !== $screen->id ) {
			return;
		}

		if ( ! $this->has_configured_secret() ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'NB Private Page Bypass: NB_PRIVATE_ACCESS_KEY is missing or empty. The bypass endpoint will fail closed with 404.', 'nb-private-page-bypass' ) . '</p></div>';
		}

		if ( null === $this->get_protected_page_id() ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'NB Private Page Bypass: the configured protected page was not found as a published WordPress Page.', 'nb-private-page-bypass' ) . '</p></div>';
		}

		if ( $this->has_endpoint_conflict() ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'NB Private Page Bypass: endpoint configuration has a conflict. Protection fails closed until endpoints are fixed.', 'nb-private-page-bypass' ) . '</p></div>';
		}
	}

	private function render_diagnostics_panel(): void {
		$page_id     = $this->get_protected_page_id();
		$page        = null !== $page_id ? get_post( $page_id ) : null;
		$secret      = $this->get_configured_secret();
		$secret_len  = strlen( $secret );
		$secret_weak = $this->is_secret_weak( $secret );
		$rows        = array(
			__( 'Configured page slug', 'nb-private-page-bypass' ) => $this->get_protected_slug(),
			__( 'Resolved page ID', 'nb-private-page-bypass' ) => null !== $page_id ? (string) $page_id : __( 'Not found', 'nb-private-page-bypass' ),
			__( 'Page title', 'nb-private-page-bypass' ) => $page instanceof WP_Post ? get_the_title( $page ) : __( 'Not found', 'nb-private-page-bypass' ),
			__( 'Post status', 'nb-private-page-bypass' ) => $page instanceof WP_Post ? $page->post_status : __( 'Not found', 'nb-private-page-bypass' ),
			__( 'Page published', 'nb-private-page-bypass' ) => $page instanceof WP_Post && 'publish' === $page->post_status ? __( 'Yes', 'nb-private-page-bypass' ) : __( 'No', 'nb-private-page-bypass' ),
			__( 'Secret configured', 'nb-private-page-bypass' ) => $this->has_configured_secret() ? __( 'Yes', 'nb-private-page-bypass' ) : __( 'No', 'nb-private-page-bypass' ),
			__( 'Secret length', 'nb-private-page-bypass' ) => $this->has_configured_secret() ? (string) $secret_len : __( 'Not configured', 'nb-private-page-bypass' ),
			__( 'Secret warning', 'nb-private-page-bypass' ) => $secret_weak ? __( 'Weak or placeholder-like. Use at least 64 random hexadecimal characters.', 'nb-private-page-bypass' ) : __( 'No obvious warning', 'nb-private-page-bypass' ),
			__( 'Cookie name', 'nb-private-page-bypass' ) => $this->get_cookie_name(),
			__( 'Cookie TTL', 'nb-private-page-bypass' ) => $this->format_duration( $this->get_cookie_ttl() ),
			__( 'Access endpoint', 'nb-private-page-bypass' ) => '/' . $this->get_access_endpoint() . '/',
			__( 'Logout endpoint', 'nb-private-page-bypass' ) => '/' . $this->get_logout_endpoint() . '/',
			__( 'HTTPS detected', 'nb-private-page-bypass' ) => is_ssl() ? __( 'Yes', 'nb-private-page-bypass' ) : __( 'No', 'nb-private-page-bypass' ),
			__( 'Secure cookie active', 'nb-private-page-bypass' ) => is_ssl() ? __( 'Yes', 'nb-private-page-bypass' ) : __( 'No', 'nb-private-page-bypass' ),
			__( 'Yoast active', 'nb-private-page-bypass' ) => defined( 'WPSEO_VERSION' ) ? __( 'Yes', 'nb-private-page-bypass' ) : __( 'No', 'nb-private-page-bypass' ),
			__( 'Rank Math active', 'nb-private-page-bypass' ) => defined( 'RANK_MATH_VERSION' ) ? __( 'Yes', 'nb-private-page-bypass' ) : __( 'No', 'nb-private-page-bypass' ),
			__( 'WPGraphQL active', 'nb-private-page-bypass' ) => defined( 'WPGRAPHQL_VERSION' ) || class_exists( 'WPGraphQL' ) ? __( 'Yes', 'nb-private-page-bypass' ) : __( 'No', 'nb-private-page-bypass' ),
			__( 'Protected page URL', 'nb-private-page-bypass' ) => null !== $page_id ? get_permalink( $page_id ) : home_url( '/' . $this->get_protected_slug() . '/' ),
			__( 'Logout URL', 'nb-private-page-bypass' ) => home_url( '/' . $this->get_logout_endpoint() . '/' ),
			__( 'Cache exclusions', 'nb-private-page-bypass' ) => '/' . $this->get_protected_slug() . '*, /' . $this->get_access_endpoint() . '*, /' . $this->get_logout_endpoint() . '*',
		);

		echo '<h2>' . esc_html__( 'Diagnostics', 'nb-private-page-bypass' ) . '</h2>';
		echo '<table class="widefat striped" style="max-width: 900px;"><tbody>';
		foreach ( $rows as $label => $value ) {
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( (string) $value ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<p>' . esc_html__( 'The full bypass URL is intentionally not displayed because it contains the private key.', 'nb-private-page-bypass' ) . '</p>';
	}

	public function handle_endpoints(): void {
		$action = get_query_var( self::QUERY_VAR );

		if ( 'access' === $action ) {
			$this->mark_do_not_cache();
			$this->handle_access_endpoint();
		}

		if ( 'logout' === $action ) {
			$this->mark_do_not_cache();
			$this->handle_logout_endpoint();
		}
	}

	public function protect_page(): void {
		if ( ! $this->is_protected_page_request() ) {
			return;
		}

		$this->mark_do_not_cache();

		if ( $this->has_valid_cookie() ) {
			nocache_headers();
			return;
		}

		if ( $this->is_authorized_preview_request() ) {
			nocache_headers();
			return;
		}

		$this->force_404();
	}

	public function send_private_headers(): void {
		if ( ! $this->is_protected_page_request() || ! $this->has_valid_cookie() ) {
			return;
		}

		$this->mark_do_not_cache();
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex', true );
		header( 'Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0', true );
		header( 'Pragma: no-cache', true );
		header( 'Expires: 0', true );
		header( 'Referrer-Policy: no-referrer', true );
	}

	public function print_robots_meta(): void {
		if ( ! $this->is_protected_page_request() || ! $this->has_valid_cookie() ) {
			return;
		}

		remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'rel_canonical' );

		echo '<meta name="robots" content="noindex,nofollow,noarchive,nosnippet,noimageindex">' . "\n";
	}

	/**
	 * @param array<string, mixed> $args Sitemap query args.
	 * @return array<string, mixed>
	 */
	public function exclude_from_wp_sitemap( array $args, string $post_type ): array {
		if ( 'page' !== $post_type ) {
			return $args;
		}

		return $this->add_excluded_page_id_to_query_args( $args );
	}

	public function exclude_from_search( WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
			return;
		}

		$page_id = $this->get_protected_page_id();
		if ( null === $page_id ) {
			return;
		}

		$excluded = $query->get( 'post__not_in' );
		$excluded = is_array( $excluded ) ? array_map( 'absint', $excluded ) : array();
		$excluded[] = $page_id;

		$query->set( 'post__not_in', array_values( array_unique( $excluded ) ) );
	}

	/**
	 * @param WP_Post[] $pages Pages.
	 * @param array<string, mixed> $parsed_args get_pages args.
	 * @return WP_Post[]
	 */
	public function exclude_from_page_lists( array $pages, array $parsed_args ): array {
		if ( is_admin() ) {
			return $pages;
		}

		$page_id = $this->get_protected_page_id();
		if ( null === $page_id ) {
			return $pages;
		}

		return array_values(
			array_filter(
				$pages,
				static fn ( $page ): bool => isset( $page->ID ) && (int) $page->ID !== $page_id
			)
		);
	}

	/**
	 * @param int[] $excluded Page IDs.
	 * @return int[]
	 */
	public function exclude_from_wp_list_pages( array $excluded ): array {
		$page_id = $this->get_protected_page_id();
		if ( null !== $page_id ) {
			$excluded[] = $page_id;
		}

		return array_values( array_unique( array_map( 'absint', $excluded ) ) );
	}

	/**
	 * @param int[] $excluded Post IDs.
	 * @return int[]
	 */
	public function exclude_from_yoast_sitemap( array $excluded ): array {
		$page_id = $this->get_protected_page_id();
		if ( null !== $page_id ) {
			$excluded[] = $page_id;
		}

		return array_values( array_unique( array_map( 'absint', $excluded ) ) );
	}

	/**
	 * @param bool $exclude Whether Rank Math should exclude the post.
	 * @param mixed $post Post ID or post object.
	 */
	public function exclude_from_rank_math_sitemap( $exclude, $post ): bool {
		$page_id = $this->get_protected_page_id();
		$post_id = $post instanceof WP_Post ? (int) $post->ID : absint( $post );

		return (bool) $exclude || ( null !== $page_id && $post_id === $page_id );
	}

	/**
	 * @param array<string, mixed>|false $url Sitemap URL entry.
	 * @param string                    $type Object type.
	 * @param mixed                     $object Sitemap object.
	 * @return array<string, mixed>|false
	 */
	public function exclude_from_rank_math_sitemap_entry( $url, $type, $object ) {
		if ( 'post' !== $type || ! $object instanceof WP_Post ) {
			return $url;
		}

		$page_id = $this->get_protected_page_id();
		if ( null !== $page_id && (int) $object->ID === $page_id ) {
			return false;
		}

		return $url;
	}

	public function protect_rest_requests( $result, WP_REST_Server $server, WP_REST_Request $request ) {
		unset( $server );

		$page_id = $this->get_protected_page_id();
		if ( null === $page_id ) {
			return $result;
		}

		$route = $request->get_route();

		if ( preg_match( '#^/wp/v2/pages/' . preg_quote( (string) $page_id, '#' ) . '(?:/|$)#', $route ) ) {
			return $this->rest_not_found_error();
		}

		if ( '/wp/v2/pages' === $route ) {
			$request->set_param( 'exclude', $this->merge_rest_excludes( $request->get_param( 'exclude' ), $page_id ) );
			return $result;
		}

		if ( '/wp/v2/search' === $route ) {
			return $result;
		}

		if ( '/oembed/1.0/embed' === $route ) {
			$url = $request->get_param( 'url' );
			if ( is_string( $url ) && $this->url_matches_protected_page( $url ) ) {
				return $this->rest_not_found_error();
			}
		}

		return $result;
	}

	/**
	 * @param array<string, mixed> $args REST page query args.
	 * @return array<string, mixed>
	 */
	public function exclude_from_rest_page_query( array $args, WP_REST_Request $request ): array {
		unset( $request );

		return $this->add_excluded_page_id_to_query_args( $args );
	}

	public function filter_rest_response( WP_HTTP_Response $response, WP_REST_Server $server, WP_REST_Request $request ): WP_HTTP_Response {
		unset( $server );

		$page_id = $this->get_protected_page_id();
		if ( null === $page_id ) {
			return $response;
		}

		$route = $request->get_route();
		if ( '/wp/v2/pages' !== $route && '/wp/v2/search' !== $route ) {
			return $response;
		}

		$data = $response->get_data();
		if ( ! is_array( $data ) ) {
			return $response;
		}

		$filtered = array();
		foreach ( $data as $item ) {
			if ( ! is_array( $item ) ) {
				$filtered[] = $item;
				continue;
			}

			$item_id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
			if ( $item_id !== $page_id ) {
				$filtered[] = $item;
			}
		}

		$response->set_data( array_values( $filtered ) );

		return $response;
	}

	/**
	 * @param array<string, mixed>|false $data oEmbed response data.
	 * @return array<string, mixed>|false
	 */
	public function filter_oembed_response_data( $data, $post, $width, $height ) {
		unset( $width, $height );

		$page_id = $this->get_protected_page_id();
		if ( null !== $page_id && $post instanceof WP_Post && (int) $post->ID === $page_id ) {
			return false;
		}

		return $data;
	}

	public function filter_pre_oembed_result( $result, $url, $args ) {
		unset( $args );

		if ( is_string( $url ) && $this->url_matches_protected_page( $url ) ) {
			return false;
		}

		return $result;
	}

	public function remove_seo_canonical( $canonical ) {
		if ( $this->is_protected_page_request() ) {
			return false;
		}

		return $canonical;
	}

	public function exclude_from_page_dropdown_html( $output ): string {
		$page_id = $this->get_protected_page_id();
		if ( is_admin() || null === $page_id || ! is_string( $output ) || '' === $output ) {
			return is_string( $output ) ? $output : '';
		}

		return (string) preg_replace( '#<option[^>]+value=[\'"]?' . preg_quote( (string) $page_id, '#' ) . '[\'"]?[^>]*>.*?</option>#i', '', $output );
	}

	private function handle_access_endpoint(): void {
		if ( ! $this->is_allowed_endpoint_method() ) {
			$this->force_404();
			return;
		}

		nocache_headers();

		$provided_key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';

		if ( ! $this->has_configured_secret() || '' === $provided_key || $this->is_rate_limited() || $this->has_endpoint_conflict() ) {
			$this->record_failed_access_attempt();
			$this->force_404();
			return;
		}

		$expected_key = $this->get_configured_secret();
		if ( ! hash_equals( $expected_key, $provided_key ) ) {
			$this->record_failed_access_attempt();
			$this->force_404();
			return;
		}

		$this->clear_failed_access_attempts();

		if ( $this->is_head_request() ) {
			wp_safe_redirect( $this->get_protected_page_url(), 302 );
			exit;
		}

		$this->set_access_cookie();

		wp_safe_redirect( $this->get_protected_page_url(), 302 );
		exit;
	}

	private function handle_logout_endpoint(): void {
		if ( ! $this->is_allowed_endpoint_method() ) {
			$this->force_404();
			return;
		}

		nocache_headers();
		if ( ! $this->is_head_request() ) {
			$this->clear_access_cookie();
		}
		wp_safe_redirect( home_url( '/' ), 302 );
		exit;
	}

	private function has_valid_cookie(): bool {
		$cookie_name = $this->get_cookie_name();
		$page_id     = $this->get_protected_page_id();

		if ( ! $this->has_configured_secret() || null === $page_id || empty( $_COOKIE[ $cookie_name ] ) ) {
			return false;
		}

		$raw_cookie = sanitize_text_field( wp_unslash( $_COOKIE[ $cookie_name ] ) );
		$parts      = explode( '.', $raw_cookie );

		if ( 3 !== count( $parts ) ) {
			return false;
		}

		list( $version, $expires, $signature ) = $parts;

		if ( self::COOKIE_VERSION !== $version || ! ctype_digit( $expires ) || '' === $signature ) {
			return false;
		}

		if ( time() > (int) $expires ) {
			return false;
		}

		$expected_signature = $this->sign_cookie_payload( $this->build_cookie_payload( $version, (int) $expires, $page_id, $cookie_name ) );

		return hash_equals( $expected_signature, $signature );
	}

	private function set_access_cookie(): void {
		$page_id = $this->get_protected_page_id();
		if ( null === $page_id ) {
			return;
		}

		$cookie_name = $this->get_cookie_name();
		$expires     = time() + $this->get_cookie_ttl();
		$payload     = $this->build_cookie_payload( self::COOKIE_VERSION, $expires, $page_id, $cookie_name );
		$value       = self::COOKIE_VERSION . '.' . $expires . '.' . $this->sign_cookie_payload( $payload );

		$this->send_cookie( $cookie_name, $value, $expires );
		$_COOKIE[ $cookie_name ] = $value;
	}

	private function clear_access_cookie(): void {
		$cookie_name = $this->get_cookie_name();

		$this->send_cookie( $cookie_name, '', time() - YEAR_IN_SECONDS );
		unset( $_COOKIE[ $cookie_name ] );
	}

	private function send_cookie( string $name, string $value, int $expires ): void {
		$args = array(
			'expires'  => $expires,
			'path'     => $this->get_cookie_path(),
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		);

		if ( defined( 'COOKIE_DOMAIN' ) && is_string( COOKIE_DOMAIN ) && '' !== COOKIE_DOMAIN ) {
			$args['domain'] = COOKIE_DOMAIN;
		}

		setcookie( $name, $value, $args );
	}

	private function sign_cookie_payload( string $payload ): string {
		$secret = $this->get_signing_secret();

		return hash_hmac( 'sha256', $payload, $secret );
	}

	private function get_signing_secret(): string {
		$configured_secret = $this->get_configured_secret();

		return wp_salt( 'auth' ) . '|' . wp_salt( 'secure_auth' ) . '|' . $configured_secret;
	}

	private function has_configured_secret(): bool {
		return defined( self::KEY_CONSTANT ) && is_string( constant( self::KEY_CONSTANT ) ) && '' !== trim( (string) constant( self::KEY_CONSTANT ) );
	}

	private function get_configured_secret(): string {
		if ( ! defined( self::KEY_CONSTANT ) || ! is_string( constant( self::KEY_CONSTANT ) ) ) {
			return '';
		}

		return trim( (string) constant( self::KEY_CONSTANT ) );
	}

	private function is_protected_page_request(): bool {
		if ( ! is_page() ) {
			return false;
		}

		$page_id = $this->get_protected_page_id();
		if ( null === $page_id ) {
			return false;
		}

		return is_page( $page_id );
	}

	private function get_protected_page_id(): ?int {
		if ( null !== $this->protected_page_id ) {
			return $this->protected_page_id > 0 ? $this->protected_page_id : null;
		}

		$page = get_page_by_path( $this->get_protected_slug(), OBJECT, 'page' );
		if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
			$this->protected_page_id = (int) $page->ID;
			return $this->protected_page_id;
		}

		$this->protected_page_id = 0;

		return null;
	}

	/**
	 * @param array<string, mixed> $args Query args.
	 * @return array<string, mixed>
	 */
	private function add_excluded_page_id_to_query_args( array $args ): array {
		$page_id = $this->get_protected_page_id();
		if ( null === $page_id ) {
			return $args;
		}

		$excluded = isset( $args['post__not_in'] ) && is_array( $args['post__not_in'] )
			? array_map( 'absint', $args['post__not_in'] )
			: array();

		$excluded[]           = $page_id;
		$args['post__not_in'] = array_values( array_unique( $excluded ) );

		return $args;
	}

	private function force_404(): void {
		global $wp_query;

		$this->mark_do_not_cache();

		if ( $wp_query instanceof WP_Query ) {
			$wp_query->set_404();
		}

		status_header( 404 );
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow, noarchive', true );
		header( 'Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0', true );
		header( 'Pragma: no-cache', true );
		header( 'Expires: 0', true );
	}

	private function mark_do_not_cache(): void {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
	}

	private function build_cookie_payload( string $version, int $expires, int $page_id, string $cookie_name ): string {
		return implode(
			'|',
			array(
				$version,
				(string) $expires,
				(string) $page_id,
				$cookie_name,
				home_url( '/' ),
			)
		);
	}

	private function get_cookie_ttl(): int {
		$ttl = self::DEFAULT_COOKIE_TTL;

		if ( defined( self::COOKIE_TTL_CONSTANT ) && is_numeric( constant( self::COOKIE_TTL_CONSTANT ) ) ) {
			$ttl = (int) constant( self::COOKIE_TTL_CONSTANT );
		}

		/**
		 * Filters the private access cookie TTL in seconds.
		 *
		 * Custom integrations, page-builder loops, custom SQL, third-party REST APIs,
		 * and GraphQL providers cannot be filtered universally without provider-specific
		 * integration. Keep custom exposure paths in mind when extending this plugin.
		 */
		$ttl = apply_filters( 'nb_private_page_cookie_ttl', $ttl );
		$ttl = is_numeric( $ttl ) ? (int) $ttl : self::DEFAULT_COOKIE_TTL;

		if ( $ttl < self::MIN_COOKIE_TTL || $ttl > self::MAX_COOKIE_TTL ) {
			return self::DEFAULT_COOKIE_TTL;
		}

		return $ttl;
	}

	private function get_cookie_path(): string {
		if ( defined( 'COOKIEPATH' ) && is_string( COOKIEPATH ) && '' !== COOKIEPATH ) {
			return COOKIEPATH;
		}

		$path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );

		return is_string( $path ) && '' !== $path ? $path : '/';
	}

	private function get_protected_page_url(): string {
		$page_id = $this->get_protected_page_id();
		$target  = null !== $page_id ? get_permalink( $page_id ) : false;

		return is_string( $target ) && '' !== $target ? $target : home_url( '/' . $this->get_protected_slug() . '/' );
	}

	private function is_allowed_endpoint_method(): bool {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';

		return in_array( $method, array( 'GET', 'HEAD' ), true );
	}

	private function is_head_request(): bool {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';

		return 'HEAD' === $method;
	}

	private function rest_not_found_error(): WP_Error {
		$this->mark_do_not_cache();

		return new WP_Error(
			'rest_post_invalid_id',
			__( 'Invalid post ID.', 'nb-private-page-bypass' ),
			array( 'status' => 404 )
		);
	}

	/**
	 * @param mixed $exclude Existing REST exclude param.
	 * @return int[]
	 */
	private function merge_rest_excludes( $exclude, int $page_id ): array {
		if ( is_array( $exclude ) ) {
			$excluded = array_map( 'absint', $exclude );
		} elseif ( is_string( $exclude ) ) {
			$excluded = array_map( 'absint', explode( ',', $exclude ) );
		} else {
			$excluded = array();
		}

		$excluded[] = $page_id;

		return array_values( array_unique( array_filter( $excluded ) ) );
	}

	private function url_matches_protected_page( string $url ): bool {
		$page_id = $this->get_protected_page_id();
		if ( null === $page_id ) {
			return false;
		}

		$protected = get_permalink( $page_id );
		if ( ! is_string( $protected ) || '' === $protected ) {
			return false;
		}

		return untrailingslashit( strtok( $url, '?' ) ?: $url ) === untrailingslashit( $protected );
	}

	private function is_authorized_preview_request(): bool {
		$page_id = $this->get_protected_page_id();
		if ( null === $page_id || ! is_preview() ) {
			return false;
		}

		return is_user_logged_in() && current_user_can( 'edit_post', $page_id );
	}

	private function has_endpoint_conflict(): bool {
		$access = $this->get_access_endpoint();
		$logout = $this->get_logout_endpoint();

		if ( '' === $access || '' === $logout || $access === $logout ) {
			return true;
		}

		return null !== get_page_by_path( $access, OBJECT, 'page' ) || null !== get_page_by_path( $logout, OBJECT, 'page' );
	}

	private function is_secret_weak( string $secret ): bool {
		if ( '' === $secret || strlen( $secret ) < 32 || hash_equals( $secret, $this->get_protected_slug() ) ) {
			return true;
		}

		return 1 === preg_match( '/replace-with|change-me|secret|password/i', $secret );
	}

	private function format_duration( int $seconds ): string {
		if ( $seconds % DAY_IN_SECONDS === 0 ) {
			return sprintf(
				/* translators: %d: number of days. */
				_n( '%d day', '%d days', (int) ( $seconds / DAY_IN_SECONDS ), 'nb-private-page-bypass' ),
				(int) ( $seconds / DAY_IN_SECONDS )
			);
		}

		if ( $seconds % HOUR_IN_SECONDS === 0 ) {
			return sprintf(
				/* translators: %d: number of hours. */
				_n( '%d hour', '%d hours', (int) ( $seconds / HOUR_IN_SECONDS ), 'nb-private-page-bypass' ),
				(int) ( $seconds / HOUR_IN_SECONDS )
			);
		}

		return sprintf(
			/* translators: %d: number of seconds. */
			_n( '%d second', '%d seconds', $seconds, 'nb-private-page-bypass' ),
			$seconds
		);
	}

	private function is_rate_limiting_disabled(): bool {
		if ( defined( self::RATE_LIMIT_DISABLED_CONSTANT ) && constant( self::RATE_LIMIT_DISABLED_CONSTANT ) ) {
			return true;
		}

		return (bool) apply_filters( 'nb_private_page_rate_limit_disabled', false );
	}

	private function get_rate_limit_key(): string {
		$remote_addr = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';

		return 'nb_private_bypass_fail_' . md5( $remote_addr );
	}

	private function is_rate_limited(): bool {
		if ( $this->is_rate_limiting_disabled() ) {
			return false;
		}

		$limit = apply_filters( 'nb_private_page_rate_limit_max_failures', self::RATE_LIMIT_MAX_FAILURES );
		$limit = is_numeric( $limit ) ? max( 1, (int) $limit ) : self::RATE_LIMIT_MAX_FAILURES;

		return (int) get_transient( $this->get_rate_limit_key() ) >= $limit;
	}

	private function record_failed_access_attempt(): void {
		if ( $this->is_rate_limiting_disabled() ) {
			return;
		}

		$count = (int) get_transient( $this->get_rate_limit_key() );
		set_transient( $this->get_rate_limit_key(), $count + 1, self::RATE_LIMIT_WINDOW );
	}

	private function clear_failed_access_attempts(): void {
		delete_transient( $this->get_rate_limit_key() );
	}

	private function get_protected_slug(): string {
		if ( $this->is_page_slug_locked_by_config() ) {
			return $this->get_configured_slug( self::PAGE_SLUG_CONSTANT, self::DEFAULT_PROTECTED_SLUG );
		}

		$option = get_option( self::OPTION_PAGE_SLUG, self::DEFAULT_PROTECTED_SLUG );
		$slug   = is_string( $option ) ? sanitize_title( $option ) : '';

		return '' !== $slug ? $slug : self::DEFAULT_PROTECTED_SLUG;
	}

	private function get_access_endpoint(): string {
		return $this->get_configured_slug( self::ACCESS_ENDPOINT_CONSTANT, self::DEFAULT_ACCESS_ENDPOINT );
	}

	private function get_logout_endpoint(): string {
		return $this->get_configured_slug( self::LOGOUT_ENDPOINT_CONSTANT, self::DEFAULT_LOGOUT_ENDPOINT );
	}

	private function get_cookie_name(): string {
		if ( ! defined( self::COOKIE_NAME_CONSTANT ) || ! is_string( constant( self::COOKIE_NAME_CONSTANT ) ) ) {
			return self::DEFAULT_COOKIE_NAME;
		}

		$cookie_name = sanitize_key( (string) constant( self::COOKIE_NAME_CONSTANT ) );

		return '' !== $cookie_name ? $cookie_name : self::DEFAULT_COOKIE_NAME;
	}

	private function get_configured_slug( string $constant_name, string $default ): string {
		if ( ! defined( $constant_name ) || ! is_string( constant( $constant_name ) ) ) {
			return $default;
		}

		$slug = sanitize_title( (string) constant( $constant_name ) );

		return '' !== $slug ? $slug : $default;
	}

	private function is_page_slug_locked_by_config(): bool {
		return defined( self::PAGE_SLUG_CONSTANT ) && is_string( constant( self::PAGE_SLUG_CONSTANT ) ) && '' !== trim( (string) constant( self::PAGE_SLUG_CONSTANT ) );
	}
}

NB_Private_Page_Bypass::instance();

register_activation_hook( __FILE__, array( 'NB_Private_Page_Bypass', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'NB_Private_Page_Bypass', 'deactivate' ) );
