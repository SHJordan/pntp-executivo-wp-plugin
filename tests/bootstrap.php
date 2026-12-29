<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}
if ( ! defined( 'WK_PNTPE_VERSION' ) ) {
	define( 'WK_PNTPE_VERSION', '1.0.2' );
}
if ( ! defined( 'WK_PNTPE_PATH' ) ) {
	define( 'WK_PNTPE_PATH', dirname( __DIR__ ) . '/' );
}
if ( ! defined( 'WK_PNTPE_URL' ) ) {
	define( 'WK_PNTPE_URL', 'https://example.org/wp-content/plugins/pntp-executivo-wp-plugin/' );
}

if ( ! class_exists( 'WP_Post', false ) ) {
	class WP_Post {
		public int $ID              = 0;
		public string $post_type    = '';
		public string $post_title   = '';
		public string $post_content = '';
		public string $post_status  = 'publish';

		/**
		 * @param array<string, mixed> $props Initial properties.
		 */
		public function __construct( array $props = array() ) {
			foreach ( $props as $k => $v ) {
				$this->$k = $v;
			}
		}
	}
}

final class WK_PNTPE_Test_State {
	/** @var string[] */
	public static array $registered_styles = array();
	/** @var array<string, array{src: string, deps: string[], ver: string}> */
	public static array $enqueued_styles = array();
	/** @var array<string, array{src: string, deps: string[], ver: string, in_footer: bool}> */
	public static array $enqueued_scripts = array();
	/** @var array<int, WP_Post> */
	public static array $posts = array();
	/** @var array<int, array<string, array<int, mixed>>> */
	public static array $post_meta = array();
	/** @var array<string, mixed> */
	public static array $options = array();
	/** @var string[] */
	public static array $actions_fired = array();
	/** @var array<string, callable> */
	public static array $action_callbacks = array();

	public static function reset(): void {
		self::$registered_styles = array();
		self::$enqueued_styles   = array();
		self::$enqueued_scripts  = array();
		self::$posts             = array();
		self::$post_meta         = array();
		self::$options           = array();
		self::$actions_fired     = array();
		self::$action_callbacks  = array();
	}

	/**
	 * @param array<string, mixed> $meta Key/value post meta.
	 */
	public static function add_post( int $id, string $post_type, string $title, array $meta = array(), string $content = '', string $status = 'publish' ): WP_Post {
		$post                = new WP_Post(
			array(
				'ID'           => $id,
				'post_type'    => $post_type,
				'post_title'   => $title,
				'post_content' => $content,
				'post_status'  => $status,
			)
		);
		self::$posts[ $id ]  = $post;
		self::$post_meta[ $id ] = array();
		foreach ( $meta as $k => $v ) {
			self::$post_meta[ $id ][ $k ] = array( $v );
		}
		return $post;
	}

	/**
	 * Recursively evaluate a WordPress meta_query structure against a post ID.
	 *
	 * @param array<int|string, mixed> $meta_query Meta query array.
	 */
	public static function matches_meta_query( int $post_id, array $meta_query ): bool {
		if ( empty( $meta_query ) ) {
			return true;
		}
		$relation = strtoupper( (string) ( $meta_query['relation'] ?? 'AND' ) );
		$results  = array();
		foreach ( $meta_query as $k => $clause ) {
			if ( 'relation' === $k || ! is_array( $clause ) ) {
				continue;
			}
			if ( isset( $clause['key'] ) ) {
				$actual  = (string) get_post_meta( $post_id, (string) $clause['key'], true );
				$compare = strtoupper( (string) ( $clause['compare'] ?? '=' ) );
				$target  = $clause['value'] ?? '';
				if ( '!=' === $compare ) {
					$results[] = ( $actual !== (string) $target );
				} elseif ( 'IN' === $compare && is_array( $target ) ) {
					$results[] = in_array( $actual, array_map( 'strval', $target ), true );
				} elseif ( 'LIKE' === $compare ) {
					$results[] = str_contains( strtolower( $actual ), strtolower( (string) $target ) );
				} else {
					$results[] = ( $actual === (string) $target );
				}
			} else {
				$results[] = self::matches_meta_query( $post_id, $clause );
			}
		}
		if ( empty( $results ) ) {
			return true;
		}
		return 'OR' === $relation
			? in_array( true, $results, true )
			: ! in_array( false, $results, true );
	}
}

if ( ! function_exists( 'get_option' ) ) {
	function get_option( string $k, $default = false ) {
		return array_key_exists( $k, WK_PNTPE_Test_State::$options ) ? WK_PNTPE_Test_State::$options[ $k ] : $default;
	}
}
if ( ! function_exists( 'sanitize_title' ) ) {
	function sanitize_title( string $s ): string {
		return strtolower( trim( (string) preg_replace( '/[^a-zA-Z0-9-]+/', '-', $s ), '-' ) );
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
if ( ! function_exists( 'wp_style_is' ) ) {
	function wp_style_is( string $handle, string $list = 'enqueued' ): bool {
		if ( 'registered' === $list ) {
			return in_array( $handle, WK_PNTPE_Test_State::$registered_styles, true );
		}
		return isset( WK_PNTPE_Test_State::$enqueued_styles[ $handle ] );
	}
}
if ( ! function_exists( 'wp_enqueue_style' ) ) {
	/**
	 * @param string[] $deps Dependencies.
	 */
	function wp_enqueue_style( string $handle, string $src = '', array $deps = array(), $ver = false ): void {
		WK_PNTPE_Test_State::$enqueued_styles[ $handle ] = array(
			'src'  => $src,
			'deps' => $deps,
			'ver'  => (string) $ver,
		);
	}
}
if ( ! function_exists( 'wp_enqueue_script' ) ) {
	/**
	 * @param string[] $deps Dependencies.
	 */
	function wp_enqueue_script( string $handle, string $src = '', array $deps = array(), $ver = false, bool $in_footer = false ): void {
		WK_PNTPE_Test_State::$enqueued_scripts[ $handle ] = array(
			'src'       => $src,
			'deps'      => $deps,
			'ver'       => (string) $ver,
			'in_footer' => $in_footer,
		);
	}
}
if ( ! function_exists( 'do_action' ) ) {
	function do_action( string $hook_name ): void {
		WK_PNTPE_Test_State::$actions_fired[] = $hook_name;
		if ( isset( WK_PNTPE_Test_State::$action_callbacks[ $hook_name ] ) ) {
			call_user_func( WK_PNTPE_Test_State::$action_callbacks[ $hook_name ] );
		}
	}
}
if ( ! function_exists( 'home_url' ) ) {
	function home_url( string $path = '' ): string {
		return 'https://example.org' . ( '' !== $path && '/' !== $path[0] ? '/' . $path : $path );
	}
}
if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( string $url ): string {
		return htmlspecialchars( $url, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'add_query_arg' ) ) {
	/**
	 * @param string|array<string, mixed> $key Query key or assoc array.
	 * @param mixed                       $val Query value or URL.
	 */
	function add_query_arg( $key, $val = '', string $url = '' ): string {
		if ( is_array( $key ) ) {
			$target = (string) $val;
			$params = $key;
		} else {
			$target = $url;
			$params = array( (string) $key => $val );
		}
		$parts = parse_url( $target );
		$query = array();
		if ( ! empty( $parts['query'] ) ) {
			parse_str( $parts['query'], $query );
		}
		foreach ( $params as $k => $v ) {
			if ( null === $v ) {
				unset( $query[ $k ] );
			} else {
				$query[ $k ] = $v;
			}
		}
		$base = explode( '?', $target, 2 )[0];
		return empty( $query ) ? $base : $base . '?' . http_build_query( $query );
	}
}
if ( ! function_exists( 'remove_accents' ) ) {
	function remove_accents( string $string ): string {
		$map = array(
			'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a',
			'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o',
			'ú' => 'u', 'ç' => 'c',
			'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A',
			'É' => 'E', 'Ê' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O',
			'Ú' => 'U', 'Ç' => 'C',
		);
		return strtr( $string, $map );
	}
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( string $text ): string {
		return trim( strip_tags( $text ) );
	}
}
if ( ! function_exists( 'wpautop' ) ) {
	function wpautop( string $text ): string {
		return '<p>' . trim( $text ) . '</p>';
	}
}
if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( string $data ): string {
		$clean = (string) preg_replace( '#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1>#is', '', $data );
		$clean = strip_tags( $clean, '<p><br><strong><em><b><i><ul><ol><li><a><h2><h3><h4><blockquote><code><pre><span><div><table><thead><tbody><tr><th><td>' );
		$clean = (string) preg_replace( '/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean );
		$clean = (string) preg_replace( '/(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1=$2#$2', $clean );
		return $clean;
	}
}
if ( ! function_exists( 'get_post_type_archive_link' ) ) {
	function get_post_type_archive_link( string $post_type ): string {
		$slugs = array(
			'pntpe_renuncia' => 'renuncia-de-receita',
			'pntpe_saude'    => 'saude',
			'pntpe_educacao' => 'educacao-assistencia-social',
		);
		$base = $slugs[ $post_type ] ?? $post_type;
		$path = function_exists( 'wk_pntpe_prefixed_slug' ) ? wk_pntpe_prefixed_slug( $base ) : 'transparencia/' . $base;
		return home_url( '/' . trim( $path, '/' ) . '/' );
	}
}
if ( ! function_exists( 'get_posts' ) ) {
	/**
	 * @param array<string, mixed> $args Query args.
	 * @return array<int, WP_Post>
	 */
	function get_posts( array $args = array() ): array {
		$pt         = (string) ( $args['post_type'] ?? '' );
		$status     = $args['post_status'] ?? 'publish';
		$statuses   = is_array( $status ) ? $status : array( (string) $status );
		$meta_query = isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) ? $args['meta_query'] : array();
		return array_values(
			array_filter(
				WK_PNTPE_Test_State::$posts,
				static function ( WP_Post $p ) use ( $pt, $statuses, $meta_query ): bool {
					if ( '' !== $pt && $p->post_type !== $pt ) {
						return false;
					}
					if ( ! in_array( 'any', $statuses, true ) && ! in_array( $p->post_status, $statuses, true ) ) {
						return false;
					}
					return WK_PNTPE_Test_State::matches_meta_query( $p->ID, $meta_query );
				}
			)
		);
	}
}
if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( int $post_id, string $key = '', bool $single = false ) {
		$all = WK_PNTPE_Test_State::$post_meta[ $post_id ] ?? array();
		if ( '' === $key ) {
			return $all;
		}
		if ( ! isset( $all[ $key ] ) ) {
			return $single ? '' : array();
		}
		return $single ? ( $all[ $key ][0] ?? '' ) : $all[ $key ];
	}
}
if ( ! function_exists( 'get_permalink' ) ) {
	function get_permalink( int $post_id ): string {
		$pt = WK_PNTPE_Test_State::$posts[ $post_id ]->post_type ?? 'post';
		return get_post_type_archive_link( $pt ) . 'item-' . $post_id . '/';
	}
}
if ( ! function_exists( 'get_the_title' ) ) {
	function get_the_title( int $post_id ): string {
		return WK_PNTPE_Test_State::$posts[ $post_id ]->post_title ?? '';
	}
}
if ( ! function_exists( 'get_post_type' ) ) {
	function get_post_type( int $post_id ): string {
		return WK_PNTPE_Test_State::$posts[ $post_id ]->post_type ?? '';
	}
}
if ( ! function_exists( 'get_post_field' ) ) {
	function get_post_field( string $field, int $post_id ): string {
		$post = WK_PNTPE_Test_State::$posts[ $post_id ] ?? null;
		return ( $post && isset( $post->$field ) ) ? (string) $post->$field : '';
	}
}
if ( ! function_exists( 'wp_get_attachment_url' ) ) {
	function wp_get_attachment_url( int $id ): string {
		return 'https://example.org/wp-content/uploads/doc-' . $id . '.pdf';
	}
}

require_once dirname( __DIR__ ) . '/includes/helpers.php';
require_once dirname( __DIR__ ) . '/includes/class-wk-pntpe-public-renderer.php';
require_once dirname( __DIR__ ) . '/includes/class-wk-pntpe-exports.php';
