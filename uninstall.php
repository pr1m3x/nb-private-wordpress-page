<?php
/**
 * Uninstall cleanup for NB Private Page Bypass.
 *
 * Deletes only this plugin's stored options. It does not delete WordPress Pages,
 * wp-config.php constants, cookies in browsers, or unrelated transients.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'nb_private_page_bypass_page_slug' );
