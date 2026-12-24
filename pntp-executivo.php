<?php
/**
 * Plugin Name:       PNTP Executivo (Dimensões 16, 18 e 19)
 * Plugin URI:        https://github.com/SHJordan/pntp-executivo-wp-plugin
 * Description:       Módulos do Poder Executivo para a Cartilha PNTP 2026 (ATRICON): Renúncia de Receita (Dim. 16), Saúde (Dim. 18) e Educação e Assistência Social (Dim. 19).
 * Version:           1.0.2
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            SHJordan
 * License:           GPL-2.0-or-later
 * Text Domain:       pntp-executivo
 *
 * @package PNTP_Executivo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WK_PNTPE_VERSION', '1.0.2' );
define( 'WK_PNTPE_PATH', plugin_dir_path( __FILE__ ) );
define( 'WK_PNTPE_URL', plugin_dir_url( __FILE__ ) );

require_once WK_PNTPE_PATH . 'includes/helpers.php';
require_once WK_PNTPE_PATH . 'includes/class-wk-pntpe-post-types.php';
require_once WK_PNTPE_PATH . 'includes/class-wk-pntpe-acf-fields.php';
require_once WK_PNTPE_PATH . 'includes/class-wk-pntpe-exports.php';
require_once WK_PNTPE_PATH . 'includes/class-wk-pntpe-public-renderer.php';

register_activation_hook(
	__FILE__,
	static function (): void {
		WK_PNTPE_Post_Types::register_post_types();
		flush_rewrite_rules();
	}
);

add_action(
	'plugins_loaded',
	static function (): void {
		WK_PNTPE_Post_Types::init();
		WK_PNTPE_ACF_Fields::init();
		WK_PNTPE_Exports::init();
		WK_PNTPE_Public_Renderer::init();
	}
);

add_action(
	'init',
	static function (): void {
		$sig = 'pntpe-transparencia-v1';
		if ( get_option( 'wk_pntpe_rewrite_signature' ) === $sig ) {
			return;
		}
		flush_rewrite_rules( false );
		update_option( 'wk_pntpe_rewrite_signature', $sig );
	},
	100
);

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_enqueue_style( 'wk-pntpe-public', WK_PNTPE_URL . 'assets/css/public.css', array(), WK_PNTPE_VERSION );
		wp_enqueue_script( 'wk-pntpe-public', WK_PNTPE_URL . 'assets/js/public.js', array(), WK_PNTPE_VERSION, true );
	}
);
