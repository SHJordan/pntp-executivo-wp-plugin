<?php
/**
 * Shared helpers for PNTP Executivo (Dimensões 16, 18 e 19).
 *
 * @package PNTP_Executivo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wk_pntpe_get_url_prefix' ) ) {
	/**
	 * Inherit configurable URL prefix from pntp-wp-plugin (default: 'transparencia').
	 */
	function wk_pntpe_get_url_prefix(): string {
		if ( function_exists( 'wk_pntp_get_url_prefix' ) ) {
			return trim( (string) wk_pntp_get_url_prefix(), '/' );
		}
		$raw = trim( (string) get_option( 'wk_pntp_url_prefix', 'transparencia' ), "/ \t\n\r\0\x0B" );
		return sanitize_title( $raw );
	}
}

if ( ! function_exists( 'wk_pntpe_prefixed_slug' ) ) {
	/**
	 * Prefix a base CPT slug with /transparencia/ (when configured).
	 */
	function wk_pntpe_prefixed_slug( string $slug ): string {
		$slug   = trim( $slug, '/' );
		$prefix = wk_pntpe_get_url_prefix();
		return '' !== $prefix ? $prefix . '/' . $slug : $slug;
	}
}

if ( ! function_exists( 'wk_pntpe_get_field' ) ) {
	/**
	 * Read ACF/SCF field with automatic post_meta fallback.
	 *
	 * @param string $key     Field name.
	 * @param int    $post_id Post ID.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	function wk_pntpe_get_field( string $key, int $post_id, $default = '' ) {
		if ( function_exists( 'get_field' ) ) {
			$val = get_field( $key, $post_id );
			if ( null !== $val && '' !== $val ) {
				return $val;
			}
		}
		$meta = get_post_meta( $post_id, $key, true );
		return ( '' !== $meta && null !== $meta ) ? $meta : $default;
	}
}

if ( ! function_exists( 'wk_pntpe_mask_cpf' ) ) {
	/**
	 * Mask formatted CPFs (000.123.456-78 -> ***.123.456-**) and explicitly labeled bare CPFs
	 * ("CPF 12345678901" -> "CPF ***.456.789-**"), preserving CNPJs and 11-digit protocol numbers.
	 */
	function wk_pntpe_mask_cpf( string $value ): string {
		$masked = (string) preg_replace( '/\b\d{3}\.(\d{3}\.\d{3})-\d{2}\b/', '***.$1-**', $value );
		return (string) preg_replace( '/\b(CPF\s*[:\-]?\s*)\d{3}(\d{3})(\d{3})\d{2}\b/i', '$1***.$2.$3-**', $masked );
	}
}

if ( ! function_exists( 'wk_pntpe_mask_document' ) ) {
	/**
	 * Mask formatted or bare 11-digit CPFs in dedicated document fields while preserving CNPJs.
	 */
	function wk_pntpe_mask_document( string $value ): string {
		$trimmed = trim( $value );
		if ( preg_match( '/^\d{11}$/', $trimmed ) ) {
			return '***.' . substr( $trimmed, 3, 3 ) . '.' . substr( $trimmed, 6, 3 ) . '-**';
		}
		return wk_pntpe_mask_cpf( $value );
	}
}

if ( ! function_exists( 'wk_pntpe_mask_cpf_in_html' ) ) {
	/**
	 * Mask CPFs only in visible HTML text nodes (including labels separated by inline tags
	 * such as `<strong>CPF:</strong> 12345678901`), preserving href/src/attribute values intact.
	 */
	function wk_pntpe_mask_cpf_in_html( string $html ): string {
		$parts = preg_split( '/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( ! is_array( $parts ) ) {
			return wk_pntpe_mask_cpf( $html );
		}
		$after_cpf_label = false;
		foreach ( $parts as $idx => $part ) {
			if ( '' === $part ) {
				continue;
			}
			if ( '<' === $part[0] ) {
				// Block-level closing/opening breaks label adjacency; inline tags preserve it.
				if ( preg_match( '/^<\/?(?:p|div|li|tr|td|th|h[1-6]|br|hr|table|section|article|header|footer|ul|ol|dl|dt|dd)\b/i', $part ) ) {
					$after_cpf_label = false;
				}
				continue;
			}
			$masked = wk_pntpe_mask_cpf( $part );
			if ( $after_cpf_label ) {
				$masked = (string) preg_replace( '/^(\s*[:\-]?\s*)\d{3}(\d{3})(\d{3})\d{2}\b/', '$1***.$2.$3-**', $masked );
			}
			$parts[ $idx ] = $masked;
			if ( '' !== trim( $part ) ) {
				$after_cpf_label = ( 1 === preg_match( '/\bCPF\s*[:\-]?\s*$/i', $part ) );
			}
		}
		return implode( '', $parts );
	}
}

if ( ! function_exists( 'wk_pntpe_csv_safe_value' ) ) {
	/**
	 * Protect CSV cells against Excel/LibreOffice Formula Injection while preserving negative numbers.
	 *
	 * @param mixed $value Raw cell value.
	 */
	function wk_pntpe_csv_safe_value( $value ): string {
		$str = wk_pntpe_mask_cpf( (string) $value );
		if ( preg_match( '/^-?(?:\d+(?:[.,]\d+)?|\d{1,3}(?:\.\d{3})+(?:,\d+)?)$/', $str ) ) {
			return $str;
		}
		if ( '' !== $str && false !== strpbrk( $str[0], "=+-@\t\r" ) ) {
			return "'" . $str;
		}
		return $str;
	}
}

if ( ! function_exists( 'wk_pntpe_format_money' ) ) {
	/**
	 * Format numeric amount as BRL (R$ 1.234,56).
	 *
	 * @param mixed $value Numeric value.
	 */
	function wk_pntpe_format_money( $value ): string {
		if ( '' === $value || null === $value ) {
			return '—';
		}
		$num = (float) str_replace( ',', '.', (string) $value );
		return 'R$ ' . number_format( $num, 2, ',', '.' );
	}
}

if ( ! function_exists( 'wk_pntpe_format_date' ) ) {
	/**
	 * Format YYYY-MM-DD or YYYYMMDD date as dd/mm/yyyy.
	 */
	function wk_pntpe_format_date( string $raw ): string {
		$raw = trim( $raw );
		if ( '' === $raw ) {
			return '—';
		}
		if ( preg_match( '/^(\d{4})(\d{2})(\d{2})$/', $raw, $m ) ) {
			return "{$m[3]}/{$m[2]}/{$m[1]}";
		}
		if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', $raw, $m ) ) {
			return "{$m[3]}/{$m[2]}/{$m[1]}";
		}
		return $raw;
	}
}

if ( ! function_exists( 'wk_pntpe_resolve_file_url' ) ) {
	/**
	 * Resolve an ACF file field (array|int|string) or fallback external URL to a string URL.
	 *
	 * @param mixed  $file_val     ACF file value.
	 * @param string $fallback_url External link fallback.
	 */
	function wk_pntpe_resolve_file_url( $file_val, string $fallback_url = '' ): string {
		if ( is_array( $file_val ) && ! empty( $file_val['url'] ) ) {
			return (string) $file_val['url'];
		}
		if ( is_numeric( $file_val ) && (int) $file_val > 0 ) {
			$u = wp_get_attachment_url( (int) $file_val );
			if ( is_string( $u ) && '' !== $u ) {
				return $u;
			}
		}
		if ( is_string( $file_val ) && '' !== trim( $file_val ) ) {
			return trim( $file_val );
		}
		return trim( $fallback_url );
	}
}
