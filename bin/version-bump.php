<?php
/**
 * Semver version reader/bumper for pntp-executivo.php.
 *
 * Usage:
 *   php bin/version-bump.php --get
 *   php bin/version-bump.php patch|minor|major
 */

declare(strict_types=1);

$plugin_file = dirname( __DIR__ ) . '/pntp-executivo.php';
$content     = file_get_contents( $plugin_file );
if ( false === $content ) {
	fwrite( STDERR, "Failed to read {$plugin_file}\n" );
	exit( 1 );
}

if ( ! preg_match( '/^\s*\*\s*Version:\s*([0-9]+\.[0-9]+\.[0-9]+)/m', $content, $m ) ) {
	fwrite( STDERR, "Version header not found\n" );
	exit( 1 );
}

$current = $m[1];
$arg     = $argv[1] ?? '--get';

if ( '--get' === $arg ) {
	echo $current . "\n";
	exit( 0 );
}

list( $major, $minor, $patch ) = array_map( 'intval', explode( '.', $current ) );

switch ( $arg ) {
	case 'major':
		++$major;
		$minor = 0;
		$patch = 0;
		break;
	case 'minor':
		++$minor;
		$patch = 0;
		break;
	case 'patch':
		++$patch;
		break;
	default:
		fwrite( STDERR, "Invalid bump type: {$arg} (use patch|minor|major|--get)\n" );
		exit( 1 );
}

$next    = "{$major}.{$minor}.{$patch}";
$updated = preg_replace(
	'/^(\s*\*\s*Version:\s*)[0-9]+\.[0-9]+\.[0-9]+/m',
	'${1}' . $next,
	$content,
	1
);
$updated = preg_replace(
	"/(define\(\s*'WK_PNTPE_VERSION',\s*')[0-9]+\.[0-9]+\.[0-9]+('\s*\);)/",
	'${1}' . $next . '${2}',
	(string) $updated,
	1
);

file_put_contents( $plugin_file, $updated );
echo $next . "\n";
