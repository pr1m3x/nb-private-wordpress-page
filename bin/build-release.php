<?php
/**
 * Build an installable release ZIP.
 */

declare(strict_types=1);

$root        = dirname(__DIR__);
$plugin_slug = 'nb-private-page-bypass';
$version     = '1.1.0-beta.1';
$dist_dir    = $root . DIRECTORY_SEPARATOR . 'dist';
$zip_path    = $dist_dir . DIRECTORY_SEPARATOR . $plugin_slug . '-' . $version . '.zip';
$sha_path    = $zip_path . '.sha256';

if (!extension_loaded('zip')) {
	fwrite(STDERR, "The PHP zip extension is required to build the release archive.\n");
	exit(1);
}

if (!is_dir($dist_dir) && !mkdir($dist_dir, 0777, true) && !is_dir($dist_dir)) {
	fwrite(STDERR, "Unable to create dist directory.\n");
	exit(1);
}

foreach (glob($dist_dir . DIRECTORY_SEPARATOR . $plugin_slug . '-*.zip*') ?: array() as $old_file) {
	if (is_file($old_file)) {
		unlink($old_file);
	}
}

$distignore = load_distignore($root . DIRECTORY_SEPARATOR . '.distignore');
$zip        = new ZipArchive();

if (true !== $zip->open($zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE)) {
	fwrite(STDERR, "Unable to create ZIP: {$zip_path}\n");
	exit(1);
}

$files = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
	RecursiveIteratorIterator::SELF_FIRST
);

foreach ($files as $file) {
	$path = $file->getPathname();
	$rel  = str_replace('\\', '/', substr($path, strlen($root) + 1));

	if ($file->isDir() || should_ignore($rel, $distignore)) {
		continue;
	}

	$zip->addFile($path, $plugin_slug . '/' . $rel);
}

$zip->close();

$hash = hash_file('sha256', $zip_path);
file_put_contents($sha_path, $hash . '  ' . basename($zip_path) . PHP_EOL);

echo "Built {$zip_path}\n";
echo "Wrote {$sha_path}\n";

/**
 * @return string[]
 */
function load_distignore(string $path): array {
	if (!is_file($path)) {
		return array();
	}

	return array_values(
		array_filter(
			array_map('trim', file($path, FILE_IGNORE_NEW_LINES) ?: array()),
			static fn (string $line): bool => '' !== $line && !str_starts_with($line, '#')
		)
	);
}

/**
 * @param string[] $patterns
 */
function should_ignore(string $relative_path, array $patterns): bool {
	foreach ($patterns as $pattern) {
		$pattern = ltrim(str_replace('\\', '/', $pattern), '/');

		if ('' === $pattern) {
			continue;
		}

		if (str_ends_with($pattern, '/*')) {
			$prefix = substr($pattern, 0, -1);
			if (str_starts_with($relative_path, $prefix)) {
				return true;
			}
		}

		if ($relative_path === $pattern || str_starts_with($relative_path, rtrim($pattern, '/') . '/')) {
			return true;
		}

		if (str_contains($pattern, '*') && fnmatch($pattern, basename($relative_path))) {
			return true;
		}
	}

	return false;
}
