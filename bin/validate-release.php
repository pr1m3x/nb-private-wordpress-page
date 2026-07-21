<?php
/**
 * Validate the generated release ZIP.
 */

declare(strict_types=1);

$root     = dirname(__DIR__);
$version  = '1.1.0-beta.1';
$slug     = 'nb-private-page-bypass';
$zip_path = $root . DIRECTORY_SEPARATOR . 'dist' . DIRECTORY_SEPARATOR . $slug . '-' . $version . '.zip';
$sha_path = $zip_path . '.sha256';

if (!extension_loaded('zip')) {
	fwrite(STDERR, "The PHP zip extension is required to inspect the release archive.\n");
	exit(1);
}

if (!is_file($zip_path)) {
	fwrite(STDERR, "Missing ZIP: {$zip_path}\n");
	exit(1);
}

if (!is_file($sha_path)) {
	fwrite(STDERR, "Missing checksum: {$sha_path}\n");
	exit(1);
}

$expected_hash_line = trim((string) file_get_contents($sha_path));
$actual_hash_line   = hash_file('sha256', $zip_path) . '  ' . basename($zip_path);

if ($expected_hash_line !== $actual_hash_line) {
	fwrite(STDERR, "Checksum mismatch.\n");
	exit(1);
}

$zip = new ZipArchive();
$zip->open($zip_path);

$required = array(
	$slug . '/nb-private-page-bypass.php',
	$slug . '/readme.txt',
	$slug . '/README.md',
	$slug . '/LICENSE',
	$slug . '/uninstall.php',
);

$forbidden_prefixes = array(
	$slug . '/.git',
	$slug . '/.github',
	$slug . '/tests/',
	$slug . '/bin/',
	$slug . '/docs/',
	$slug . '/vendor/',
	$slug . '/dist/',
	$slug . '/composer.json',
	$slug . '/composer.lock',
);

for ($i = 0; $i < $zip->numFiles; $i++) {
	$name = $zip->getNameIndex($i);
	foreach ($forbidden_prefixes as $prefix) {
		if (str_starts_with($name, $prefix)) {
			fwrite(STDERR, "Forbidden release file: {$name}\n");
			exit(1);
		}
	}
}

foreach ($required as $file) {
	if (false === $zip->locateName($file)) {
		fwrite(STDERR, "Required release file missing: {$file}\n");
		exit(1);
	}
}

$zip->close();

echo "Release artifact validated: {$zip_path}\n";
