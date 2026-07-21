<?php
/**
 * Lightweight sensitive-data scanner for the working tree.
 */

declare(strict_types=1);

$root = dirname(__DIR__);

$patterns = array(
	'client domain' => '/eloudaskiathos\.com/i',
	'client slug' => '/info2026a1/i',
	'security placeholder' => '/security@example\.com/i',
	'private key assignment' => '/define\s*\(\s*[\'"]NB_PRIVATE_ACCESS_KEY[\'"]\s*,\s*[\'"](?!replace-with-a-long-random-secret|YOUR_SECRET_KEY)[^\'"]+/i',
	'email address' => '/(?<!git)[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
	'IPv4 address' => '/\b(?:\d{1,3}\.){3}\d{1,3}\b/',
	'Windows user path' => '/C:\\\\Users\\\\/i',
	'database password' => '/DB_PASSWORD/i',
);

$ignored_dirs = array('.git', 'vendor', 'dist', 'coverage', 'wp-content', 'tests', 'bin');
$findings     = array();

$files = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

foreach ($files as $file) {
	if (!$file->isFile()) {
		continue;
	}

	$path = $file->getPathname();
	$rel  = str_replace('\\', '/', substr($path, strlen($root) + 1));

	foreach ($ignored_dirs as $dir) {
		if (str_starts_with($rel, $dir . '/')) {
			continue 2;
		}
	}

	$content = (string) file_get_contents($path);
	foreach ($patterns as $label => $pattern) {
		if (preg_match($pattern, $content)) {
			$findings[] = "{$rel}: {$label}";
		}
	}
}

if ($findings) {
	fwrite(STDERR, "Sensitive-data scan findings:\n- " . implode("\n- ", $findings) . "\n");
	exit(1);
}

echo "Sensitive-data scan passed.\n";
