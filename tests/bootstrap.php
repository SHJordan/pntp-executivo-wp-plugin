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
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( string $s ): string {
		return (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $s ) );
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( string $s ): string {
		return trim( strip_tags( $s ) );
	}
}
if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return is_string( $value ) ? stripslashes( $value ) : $value;
	}
}
if ( ! function_exists( 'absint' ) ) {
	function absint( $val ): int {
		return abs( (int) $val );
	}
}

require_once dirname( __DIR__ ) . '/includes/helpers.php';
require_once dirname( __DIR__ ) . '/includes/class-wk-pntpe-public-renderer.php';
require_once dirname( __DIR__ ) . '/includes/class-wk-pntpe-exports.php';
