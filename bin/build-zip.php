<?php
/**
 * Build a clean WordPress-installable ZIP archive in build/.
 */

declare(strict_types=1);

$root        = dirname( __DIR__ );
$plugin_file = $root . '/pntp-executivo.php';
$content     = (string) file_get_contents( $plugin_file );

if ( ! preg_match( '/^\s*\*\s*Version:\s*([0-9]+\.[0-9]+\.[0-9]+)/m', $content, $m ) ) {
	fwrite( STDERR, "Version header not found\n" );
	exit( 1 );
}

$version   = $m[1];
$slug      = 'pntp-executivo-wp-plugin';
$build_dir = $root . '/build';
if ( ! is_dir( $build_dir ) ) {
	mkdir( $build_dir, 0775, true );
}

$zip_path = "{$build_dir}/{$slug}-{$version}.zip";
if ( file_exists( $zip_path ) ) {
	unlink( $zip_path );
}

$zip = new ZipArchive();
if ( true !== $zip->open( $zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
	fwrite( STDERR, "Cannot create {$zip_path}\n" );
	exit( 1 );
}

$entries = array(
	'pntp-executivo.php',
	'README.md',
);

foreach ( $entries as $rel ) {
	$full = $root . '/' . $rel;
	if ( is_file( $full ) ) {
		$zip->addFile( $full, "{$slug}/{$rel}" );
	}
}

$dirs = array( 'includes', 'templates', 'assets' );
foreach ( $dirs as $dir ) {
	$dir_path = $root . '/' . $dir;
	if ( ! is_dir( $dir_path ) ) {
		continue;
	}
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $dir_path, RecursiveDirectoryIterator::SKIP_DOTS )
	);
	foreach ( $iterator as $file ) {
		/** @var SplFileInfo $file */
		if ( ! $file->isFile() ) {
			continue;
		}
		$rel = str_replace( '\\', '/', substr( $file->getPathname(), strlen( $root ) + 1 ) );
		$zip->addFile( $file->getPathname(), "{$slug}/{$rel}" );
	}
}

$zip->close();
echo "Built {$zip_path}\n";
