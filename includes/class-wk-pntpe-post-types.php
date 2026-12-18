<?php
/**
 * Custom Post Types, /transparencia/ rewrite slugs, legacy 301 redirects & template loader.
 *
 * @package PNTP_Executivo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WK_PNTPE_Post_Types {

	/**
	 * Base slugs for legacy 301 redirect support.
	 *
	 * @var array<string, string>
	 */
	public const BASE_SLUGS = array(
		'pntpe_renuncia' => 'renuncia-de-receita',
		'pntpe_saude'    => 'saude',
		'pntpe_educacao' => 'educacao-assistencia-social',
	);

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_post_types' ) );
		add_action( 'template_redirect', array( __CLASS__, 'redirect_legacy_unprefixed_urls' ), 1 );
		add_filter( 'template_include', array( __CLASS__, 'load_templates' ) );
	}

	public static function register_post_types(): void {
		register_post_type(
			'pntpe_renuncia',
			array(
				'labels'       => array(
					'name'          => 'Renúncia de Receita (Dim. 16)',
					'singular_name' => 'Renúncia de Receita',
					'menu_name'     => 'Renúncia de Receita',
					'add_new_item'  => 'Novo Registro de Renúncia',
				),
				'public'       => true,
				'has_archive'  => wk_pntpe_prefixed_slug( 'renuncia-de-receita' ),
				'rewrite'      => array(
					'slug'       => wk_pntpe_prefixed_slug( 'renuncia-de-receita' ),
					'with_front' => false,
				),
				'menu_icon'    => 'dashicons-chart-pie',
				'supports'     => array( 'title', 'editor' ),
				'show_in_rest' => true,
			)
		);

		register_post_type(
			'pntpe_saude',
			array(
				'labels'       => array(
					'name'          => 'Saúde (Dim. 18)',
					'singular_name' => 'Registro de Saúde',
					'menu_name'     => 'Saúde (Dim. 18)',
					'add_new_item'  => 'Novo Registro de Saúde',
				),
				'public'       => true,
				'has_archive'  => wk_pntpe_prefixed_slug( 'saude' ),
				'rewrite'      => array(
					'slug'       => wk_pntpe_prefixed_slug( 'saude' ),
					'with_front' => false,
				),
				'menu_icon'    => 'dashicons-heart',
				'supports'     => array( 'title', 'editor' ),
				'show_in_rest' => true,
			)
		);

		register_post_type(
			'pntpe_educacao',
			array(
				'labels'       => array(
					'name'          => 'Educação e Assistência Social (Dim. 19)',
					'singular_name' => 'Registro de Educação/Assistência',
					'menu_name'     => 'Educação e Assistência',
					'add_new_item'  => 'Novo Registro de Educação/Assistência',
				),
				'public'       => true,
				'has_archive'  => wk_pntpe_prefixed_slug( 'educacao-assistencia-social' ),
				'rewrite'      => array(
					'slug'       => wk_pntpe_prefixed_slug( 'educacao-assistencia-social' ),
					'with_front' => false,
				),
				'menu_icon'    => 'dashicons-welcome-learn-more',
				'supports'     => array( 'title', 'editor' ),
				'show_in_rest' => true,
			)
		);
	}

	/**
	 * Redirect legacy unprefixed URLs (e.g. /saude/ -> /transparencia/saude/) with HTTP 301.
	 */
	public static function redirect_legacy_unprefixed_urls(): void {
		$prefix = wk_pntpe_get_url_prefix();
		if ( '' === $prefix || ! is_404() ) {
			return;
		}
		$req_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path    = trim( (string) wp_parse_url( $req_uri, PHP_URL_PATH ), '/' );
		$query   = (string) wp_parse_url( $req_uri, PHP_URL_QUERY );

		foreach ( self::BASE_SLUGS as $base ) {
			if ( $path === $base || str_starts_with( $path, $base . '/' ) ) {
				$target = home_url( '/' . $prefix . '/' . $path . '/' );
				if ( '' !== $query ) {
					$target .= '?' . $query;
				}
				wp_safe_redirect( $target, 301 );
				exit;
			}
		}
	}

	/**
	 * Load plugin templates for Executive CPT archives and singles.
	 */
	public static function load_templates( string $template ): string {
		if ( is_post_type_archive( 'pntpe_renuncia' ) ) {
			return WK_PNTPE_PATH . 'templates/archive-renuncia.php';
		}
		if ( is_post_type_archive( 'pntpe_saude' ) ) {
			return WK_PNTPE_PATH . 'templates/archive-saude.php';
		}
		if ( is_post_type_archive( 'pntpe_educacao' ) ) {
			return WK_PNTPE_PATH . 'templates/archive-educacao.php';
		}
		if ( is_singular( array_keys( self::BASE_SLUGS ) ) ) {
			return WK_PNTPE_PATH . 'templates/single-executivo.php';
		}
		return $template;
	}
}
