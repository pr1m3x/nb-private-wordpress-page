<?php
/**
 * Static release-readiness tests.
 */

declare(strict_types=1);

$root = dirname(__DIR__);

$tests = array(
	'plugin file exists' => is_file($root . '/nb-private-page-bypass.php'),
	'readme exists' => is_file($root . '/readme.txt'),
	'github readme exists' => is_file($root . '/README.md'),
	'license exists' => is_file($root . '/LICENSE'),
	'security policy exists' => is_file($root . '/SECURITY.md'),
	'plugin version is beta' => contains('/nb-private-page-bypass.php', 'Version: 1.1.0-beta.1'),
	'readme stable tag is beta' => contains('/readme.txt', 'Stable tag: 1.1.0-beta.1'),
	'license header uses SPDX id' => contains('/nb-private-page-bypass.php', 'License: GPL-2.0-or-later'),
	'no client slug in root files' => !tree_contains('/info2026a1/i'),
	'no client domain in root files' => !tree_contains('/eloudaskiathos\.com/i'),
	'no unresolved security email' => !tree_contains('/security@example\.com/i'),
	'README documents beta warning' => contains('/README.md', 'This is a beta release'),
	'SECURITY uses private reporting' => contains('/SECURITY.md', "GitHub's private vulnerability reporting"),
	'distignore excludes development files' => contains('/.distignore', '/tests') && contains('/.distignore', '/.github'),
);

$failed = 0;
foreach ($tests as $name => $passed) {
	echo ($passed ? 'PASS' : 'FAIL') . " {$name}\n";
	if (!$passed) {
		$failed++;
	}
}

exit($failed > 0 ? 1 : 0);

function contains(string $relative_path, string $needle): bool {
	$path = dirname(__DIR__) . $relative_path;

	return is_file($path) && str_contains((string) file_get_contents($path), $needle);
}

function tree_contains(string $regex): bool {
	$root    = dirname(__DIR__);
	$ignored = array('.git', 'vendor', 'dist', 'coverage', 'wp-content', 'tests', 'bin');
	$files   = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

	foreach ($files as $file) {
		if (!$file->isFile()) {
			continue;
		}

		$rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
		foreach ($ignored as $dir) {
			if (str_starts_with($rel, $dir . '/')) {
				continue 2;
			}
		}

		if (preg_match($regex, (string) file_get_contents($file->getPathname()))) {
			return true;
		}
	}

	return false;
}
