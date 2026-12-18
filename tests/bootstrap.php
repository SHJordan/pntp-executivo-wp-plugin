<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}
if ( ! function_exists( 'get_option' ) ) {
	function get_option( string $k, $default = false ) {
		return $default;
	}
}
if ( ! function_exists( 'sanitize_title' ) ) {
	function sanitize_title( string $s ): string {
		return strtolower( trim( preg_replace( '/[^a-zA-Z0-9-]+/', '-', $s ), '-' ) );
	}
}

require_once dirname( __DIR__ ) . '/includes/helpers.php';
