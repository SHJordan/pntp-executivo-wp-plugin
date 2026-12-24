<?php
/**
 * Open Data exports (CSV with Formula Injection guard + JSON) for PNTP Executivo.
 *
 * @package PNTP_Executivo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WK_PNTPE_Exports {

	public static function init(): void {
		add_action( 'template_redirect', array( __CLASS__, 'handle_export' ), 5 );
	}

	/**
	 * Build export URL preserving active filters.
	 *
	 * @param string               $post_type CPT slug.
	 * @param string               $format    csv|json.
	 * @param array<string, string> $filters  Active filters.
	 */
	public static function get_export_url( string $post_type, string $format, array $filters = array() ): string {
		$base = (string) get_post_type_archive_link( $post_type );
		$args = array(
			'wk_pntpe_export'  => $format,
			'wk_pntpe_context' => $post_type,
		);
		foreach ( array( 'visao', 'busca', 'exercicio' ) as $k ) {
			if ( ! empty( $filters[ $k ] ) ) {
				$args[ $k ] = $filters[ $k ];
			}
		}
		return add_query_arg( $args, $base );
	}

	/**
	 * Canonical CSV column headers per Executive CPT (always emitted, including empty sets).
	 *
	 * @param string $pt CPT slug.
	 * @return string[]
	 */
	public static function get_csv_columns( string $pt ): array {
		if ( 'pntpe_renuncia' === $pt ) {
			return array(
				'titulo',
				'criterio',
				'exercicio',
				'especie_beneficio',
				'fundamentacao_legal',
				'beneficiario',
				'cpf_cnpj',
				'valor_previsto',
				'valor_realizado',
				'nome_projeto',
				'documento_url',
			);
		}
		if ( 'pntpe_saude' === $pt ) {
			return array(
				'titulo',
				'criterio',
				'exercicio',
				'unidade_saude',
				'especialidade_tipo',
				'profissional_protocolo',
				'horario_instrucoes',
				'quantidade_posicao',
				'situacao',
				'data_referencia',
				'documento_url',
			);
		}
		return array(
			'titulo',
			'criterio',
			'exercicio',
			'unidade_segmento',
			'identificacao_membro',
			'detalhe_criterio',
			'posicao_mandato',
			'situacao',
			'data_referencia',
			'documento_url',
		);
	}

	public static function handle_export(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only open data export.
		if ( ! isset( $_GET['wk_pntpe_export'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only open data export.
		$format = sanitize_key( (string) wp_unslash( $_GET['wk_pntpe_export'] ) );
		if ( ! in_array( $format, array( 'csv', 'json' ), true ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only open data export.
		$pt = isset( $_GET['wk_pntpe_context'] ) ? sanitize_key( (string) wp_unslash( $_GET['wk_pntpe_context'] ) ) : '';
		if ( ! isset( WK_PNTPE_Post_Types::BASE_SLUGS[ $pt ] ) ) {
			return;
		}

		$cfg     = WK_PNTPE_Public_Renderer::get_dimension_config( $pt );
		$filters = WK_PNTPE_Public_Renderer::get_filters_from_request( $pt, true );
		$posts   = WK_PNTPE_Public_Renderer::query_posts( $pt, $filters );
		$rows    = array();

		foreach ( $posts as $post ) {
			$pid = (int) $post->ID;
			if ( 'pntpe_renuncia' === $pt ) {
				$rows[] = array(
					'titulo'              => wk_pntpe_mask_cpf( get_the_title( $pid ) ),
					'criterio'            => (string) wk_pntpe_get_field( 'categoria_renuncia', $pid ),
					'exercicio'           => (string) wk_pntpe_get_field( 'exercicio', $pid ),
					'especie_beneficio'   => wk_pntpe_mask_cpf( (string) wk_pntpe_get_field( 'especie_beneficio', $pid ) ),
					'fundamentacao_legal' => wk_pntpe_mask_cpf( (string) wk_pntpe_get_field( 'fundamentacao_legal', $pid ) ),
					'beneficiario'        => wk_pntpe_mask_cpf( (string) wk_pntpe_get_field( 'beneficiario', $pid ) ),
					'cpf_cnpj'            => wk_pntpe_mask_document( (string) wk_pntpe_get_field( 'cpf_cnpj_beneficiario', $pid ) ),
					'valor_previsto'      => (string) wk_pntpe_get_field( 'valor_previsto', $pid ),
					'valor_realizado'     => (string) wk_pntpe_get_field( 'valor_realizado', $pid ),
					'nome_projeto'        => wk_pntpe_mask_cpf( (string) wk_pntpe_get_field( 'nome_projeto', $pid ) ),
					'documento_url'       => wk_pntpe_resolve_file_url( wk_pntpe_get_field( 'arquivo_documento', $pid ), (string) wk_pntpe_get_field( 'link_documento', $pid ) ),
				);
			} elseif ( 'pntpe_saude' === $pt ) {
				$rows[] = array(
					'titulo'                 => wk_pntpe_mask_cpf( get_the_title( $pid ) ),
					'criterio'               => (string) wk_pntpe_get_field( 'categoria_saude', $pid ),
					'exercicio'              => (string) wk_pntpe_get_field( 'exercicio', $pid ),
					'unidade_saude'          => wk_pntpe_mask_cpf( (string) wk_pntpe_get_field( 'unidade_saude', $pid ) ),
					'especialidade_tipo'     => wk_pntpe_mask_cpf( (string) wk_pntpe_get_field( 'especialidade_tipo', $pid ) ),
					'profissional_protocolo' => wk_pntpe_mask_document( (string) wk_pntpe_get_field( 'profissional_protocolo', $pid ) ),
					'horario_instrucoes'     => wk_pntpe_mask_cpf( (string) wk_pntpe_get_field( 'horario_instrucoes', $pid ) ),
					'quantidade_posicao'     => (string) wk_pntpe_get_field( 'quantidade_posicao', $pid ),
					'situacao'               => (string) wk_pntpe_get_field( 'situacao', $pid ),
					'data_referencia'        => wk_pntpe_format_date( (string) wk_pntpe_get_field( 'data_referencia', $pid ) ),
					'documento_url'          => wk_pntpe_resolve_file_url( wk_pntpe_get_field( 'arquivo_documento', $pid ), (string) wk_pntpe_get_field( 'link_documento', $pid ) ),
				);
			} else {
				$rows[] = array(
					'titulo'               => wk_pntpe_mask_cpf( get_the_title( $pid ) ),
					'criterio'             => (string) wk_pntpe_get_field( 'categoria_educacao', $pid ),
					'exercicio'            => (string) wk_pntpe_get_field( 'exercicio', $pid ),
					'unidade_segmento'     => wk_pntpe_mask_cpf( (string) wk_pntpe_get_field( 'unidade_segmento', $pid ) ),
					'identificacao_membro' => wk_pntpe_mask_document( (string) wk_pntpe_get_field( 'identificacao_membro', $pid ) ),
					'detalhe_criterio'     => wk_pntpe_mask_cpf( (string) wk_pntpe_get_field( 'detalhe_criterio', $pid ) ),
					'posicao_mandato'      => (string) wk_pntpe_get_field( 'posicao_mandato', $pid ),
					'situacao'             => (string) wk_pntpe_get_field( 'situacao', $pid ),
					'data_referencia'      => wk_pntpe_format_date( (string) wk_pntpe_get_field( 'data_referencia', $pid ) ),
					'documento_url'        => wk_pntpe_resolve_file_url( wk_pntpe_get_field( 'arquivo_documento', $pid ), (string) wk_pntpe_get_field( 'link_documento', $pid ) ),
				);
			}
		}

		$visao_slug  = sanitize_key( (string) $filters['visao'] );
		$visao_label = 'todos' === $visao_slug
			? 'Todos os critérios'
			: (string) ( $cfg['tabs'][ $visao_slug ]['label'] ?? $visao_slug );
		$filename    = WK_PNTPE_Post_Types::BASE_SLUGS[ $pt ] . '-' . $visao_slug . '-' . gmdate( 'Y-m-d' ) . '.' . $format;

		if ( 'json' === $format ) {
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
			echo wp_json_encode(
				array(
					'context'      => $pt,
					'visao'        => $visao_slug,
					'visao_label'  => $visao_label,
					'filters'      => $filters,
					'total'        => count( $rows ),
					'generated_at' => gmdate( 'c' ),
					'items'        => $rows,
				),
				JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			);
			exit;
		}

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		$out = fopen( 'php://output', 'w' );
		if ( false !== $out ) {
			fwrite( $out, "\xEF\xBB\xBF" );
			$columns = self::get_csv_columns( $pt );
			fputcsv( $out, $columns );
			foreach ( $rows as $row ) {
				$ordered = array();
				foreach ( $columns as $col ) {
					$ordered[] = wk_pntpe_csv_safe_value( $row[ $col ] ?? '' );
				}
				fputcsv( $out, $ordered );
			}
			fclose( $out );
		}
		exit;
	}
}
