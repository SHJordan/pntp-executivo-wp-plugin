<?php
/**
 * Sober institutional public renderer for PNTP Executivo (Dimensões 16, 18 e 19).
 *
 * Uses canonical `wk-pntp-ds` primitives and `--pntp-*` tokens from `pntp-wp-plugin`.
 *
 * @package PNTP_Executivo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WK_PNTPE_Public_Renderer {

	public const PUBLIC_STYLE_HANDLE        = 'wk-pntpe-public';
	public const STANDALONE_FALLBACK_HANDLE = 'wk-pntpe-standalone-fallback';
	public const PUBLIC_SCRIPT_HANDLE       = 'wk-pntpe-public';

	public static function init(): void {
		add_shortcode( 'pntp_renuncia_receita', static fn () => self::render_archive( 'pntpe_renuncia' ) );
		add_shortcode( 'pntp_saude', static fn () => self::render_archive( 'pntpe_saude' ) );
		add_shortcode( 'pntp_educacao_assistencia', static fn () => self::render_archive( 'pntpe_educacao' ) );
	}

	/**
	 * Resolve public stylesheet dependencies, declaring `wk-pntp-ds` when registered by Core.
	 *
	 * @return string[]
	 */
	public static function get_style_dependencies(): array {
		return ( function_exists( 'wp_style_is' ) && wp_style_is( 'wk-pntp-ds', 'registered' ) )
			? array( 'wk-pntp-ds' )
			: array();
	}

	/**
	 * Enqueue frontend stylesheet (with conditional `wk-pntp-ds` dependency or standalone fallback) and PJAX script.
	 */
	public static function enqueue_assets(): void {
		$deps = self::get_style_dependencies();
		if ( empty( $deps ) ) {
			wp_enqueue_style(
				self::STANDALONE_FALLBACK_HANDLE,
				WK_PNTPE_URL . 'assets/css/standalone-fallback.css',
				array(),
				WK_PNTPE_VERSION
			);
			$deps = array( self::STANDALONE_FALLBACK_HANDLE );
		}
		wp_enqueue_style(
			self::PUBLIC_STYLE_HANDLE,
			WK_PNTPE_URL . 'assets/css/public.css',
			$deps,
			WK_PNTPE_VERSION
		);
		wp_enqueue_script(
			self::PUBLIC_SCRIPT_HANDLE,
			WK_PNTPE_URL . 'assets/js/public.js',
			array(),
			WK_PNTPE_VERSION,
			true
		);
	}

	/**
	 * Map semantic status strings to canonical `.pntp-badge` modifier classes (4px radius, no pills).
	 */
	public static function get_status_badge_class( string $status ): string {
		$norm = strtolower( trim( remove_accents( $status ) ) );
		if ( '' === $norm || '—' === $norm || '-' === $norm ) {
			return 'pntp-badge pntp-badge--neutral';
		}
		foreach ( array( 'indispon', 'nao dispon', 'nao atend', 'irreg', 'falta', 'cancel', 'inativ', 'desativ', 'suspens', 'encerrad' ) as $danger ) {
			if ( str_contains( $norm, $danger ) ) {
				return 'pntp-badge pntp-badge--danger';
			}
		}
		foreach ( array( 'aguard', 'andamento', 'analise', 'baixo', 'parcial', 'pendente', 'fila' ) as $warn ) {
			if ( str_contains( $norm, $warn ) ) {
				return 'pntp-badge pntp-badge--warn';
			}
		}
		if ( 1 === preg_match( '/(?:^|\s)(?:nao|sem)\s+/', $norm ) ) {
			return 'pntp-badge pntp-badge--neutral';
		}
		foreach ( array( 'dispon', 'ativo', 'ativa', 'conclu', 'regular', 'vigente', 'atendid', 'homolog' ) as $ok ) {
			if ( str_contains( $norm, $ok ) ) {
				return 'pntp-badge pntp-badge--ok';
			}
		}
		return 'pntp-badge pntp-badge--neutral';
	}

	/**
	 * Configuration matrix for all 3 Executive dimensions and their 14 PNTP 2026 criteria.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_dimension_config( string $post_type ): array {
		$configs = array(
			'pntpe_renuncia' => array(
				'kicker'      => 'Dimensão 16 · Poder Executivo',
				'title'       => 'Renúncia de Receita',
				'description' => 'Desonerações tributárias, fundamentação legal, valores previstos e realizados, beneficiários e projetos de incentivo à cultura e esporte (PNTP 16.1 a 16.4).',
				'meta_key'    => 'categoria_renuncia',
				'default_tab' => 'desoneracoes',
				'tabs'        => array(
					'desoneracoes'    => array( 'label' => '16.1 Desonerações e Fundamentação', 'desc' => 'Desonerações tributárias concedidas, espécie do benefício e fundamentação legal individualizada.' ),
					'valores'         => array( 'label' => '16.2 Valores Previstos e Realizados', 'desc' => 'Estimativas previstas e valores realizados das renúncias de receita por exercício.' ),
					'beneficiarios'   => array( 'label' => '16.3 Beneficiários', 'desc' => 'Identificação dos beneficiários de desonerações, isenções e incentivos fiscais (com proteção LGPD para CPF).' ),
					'cultura-esporte' => array( 'label' => '16.4 Incentivo à Cultura e Esporte', 'desc' => 'Projetos culturais e esportivos aprovados, beneficiários e valores incentivados.' ),
				),
			),
			'pntpe_saude'    => array(
				'kicker'      => 'Dimensão 18 · Poder Executivo',
				'title'       => 'Transparência na Saúde',
				'description' => 'Plano Municipal de Saúde, PAS/RAG, serviços, lista de espera de regulação, medicamentos SUS, estoques das farmácias públicas e Conselho Municipal de Saúde (PNTP 18.1 a 18.6).',
				'meta_key'    => 'categoria_saude',
				'default_tab' => 'planos',
				'tabs'        => array(
					'planos'       => array( 'label' => '18.1 Planos, PAS e RAG', 'desc' => 'Plano Municipal de Saúde, Programação Anual de Saúde e Relatório Anual de Gestão.' ),
					'servicos'     => array( 'label' => '18.2 Serviços e Profissionais', 'desc' => 'Unidades de saúde, horários de atendimento, especialidades e profissionais prestadores.' ),
					'regulacao'    => array( 'label' => '18.3 Fila de Regulação', 'desc' => 'Lista de espera de regulação para consultas, exames e procedimentos (anonimizada conforme LGPD).' ),
					'medicamentos' => array( 'label' => '18.4 Medicamentos SUS', 'desc' => 'Relação Municipal de Medicamentos (REMUME), alto custo e orientações de como obter.' ),
					'estoques'     => array( 'label' => '18.5 Estoques nas Farmácias', 'desc' => 'Estoques atualizados de medicamentos disponíveis nas farmácias públicas municipais.' ),
					'conselho'     => array( 'label' => '18.6 Conselho de Saúde', 'desc' => 'Composição atualizada, calendário e atas do Conselho Municipal de Saúde.' ),
				),
			),
			'pntpe_educacao' => array(
				'kicker'      => 'Dimensão 19 · Poder Executivo',
				'title'       => 'Educação e Assistência Social',
				'description' => 'Plano Municipal de Educação e resultados, lista de espera em creches públicas com critérios de priorização, Conselho do FUNDEB e Conselho de Assistência Social (PNTP 19.1 a 19.4).',
				'meta_key'    => 'categoria_educacao',
				'default_tab' => 'plano-educacao',
				'tabs'        => array(
					'plano-educacao'       => array( 'label' => '19.1 Plano de Educação e Resultados', 'desc' => 'Plano Municipal de Educação (PME) e relatórios periódicos de monitoramento e resultados.' ),
					'creches'              => array( 'label' => '19.2 Lista de Espera em Creches', 'desc' => 'Fila pública de vagas em creches municipais (protocolo LGPD) e critérios legais de priorização.' ),
					'conselho-fundeb'      => array( 'label' => '19.3 Conselho do FUNDEB', 'desc' => 'Composição, representantes e funcionamento do CACS-FUNDEB.' ),
					'conselho-assistencia' => array( 'label' => '19.4 Conselho de Assistência Social', 'desc' => 'Composição, atas e funcionamento do Conselho Municipal de Assistência Social (CMAS).' ),
				),
			),
		);

		return $configs[ $post_type ] ?? $configs['pntpe_renuncia'];
	}

	/**
	 * Read sanitized public filters from $_GET without using reserved WP query vars.
	 *
	 * @param string $post_type CPT slug.
	 * @param bool   $allow_all Allow `visao=todos` (used by full-dimension open data exports).
	 * @return array{visao: string, busca: string, exercicio: string, pagina: int}
	 */
	public static function get_filters_from_request( string $post_type, bool $allow_all = false ): array {
		$cfg = self::get_dimension_config( $post_type );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only query params.
		$visao = isset( $_GET['visao'] ) ? sanitize_key( (string) wp_unslash( $_GET['visao'] ) ) : $cfg['default_tab'];
		if ( ! ( $allow_all && 'todos' === $visao ) && ! isset( $cfg['tabs'][ $visao ] ) ) {
			$visao = $cfg['default_tab'];
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only query params.
		$busca = isset( $_GET['busca'] ) ? sanitize_text_field( (string) wp_unslash( $_GET['busca'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only query params.
		$ex = isset( $_GET['exercicio'] ) ? sanitize_text_field( (string) wp_unslash( $_GET['exercicio'] ) ) : '';
		if ( '' !== $ex && ! preg_match( '/^\d{4}$/', $ex ) ) {
			$ex = '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only query params.
		$pagina = isset( $_GET['pagina'] ) ? max( 1, absint( wp_unslash( $_GET['pagina'] ) ) ) : 1;

		return array(
			'visao'     => $visao,
			'busca'     => $busca,
			'exercicio' => $ex,
			'pagina'    => $pagina,
		);
	}

	/**
	 * Query published posts matching filters.
	 *
	 * @param array{visao: string, busca: string, exercicio: string, pagina: int} $filters Active filters.
	 * @return array<int, WP_Post>
	 */
	public static function query_posts( string $post_type, array $filters ): array {
		$cfg        = self::get_dimension_config( $post_type );
		$meta_query = array();
		if ( 'todos' !== $filters['visao'] ) {
			if ( 'pntpe_renuncia' === $post_type && 'valores' === $filters['visao'] ) {
				// Preserve legacy 16.1–16.2 records stored under `desoneracoes` with monetary amounts.
				$meta_query[] = array(
					'relation' => 'OR',
					array(
						'key'     => $cfg['meta_key'],
						'value'   => 'valores',
						'compare' => '=',
					),
					array(
						'relation' => 'AND',
						array(
							'key'     => $cfg['meta_key'],
							'value'   => 'desoneracoes',
							'compare' => '=',
						),
						array(
							'relation' => 'OR',
							array(
								'key'     => 'valor_previsto',
								'value'   => '',
								'compare' => '!=',
							),
							array(
								'key'     => 'valor_realizado',
								'value'   => '',
								'compare' => '!=',
							),
						),
					),
				);
			} else {
				$meta_query[] = array(
					'key'     => $cfg['meta_key'],
					'value'   => $filters['visao'],
					'compare' => '=',
				);
			}
		}

		if ( '' !== $filters['exercicio'] ) {
			$meta_query[] = array(
				'key'     => 'exercicio',
				'value'   => $filters['exercicio'],
				'compare' => '=',
			);
		}

		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_query'     => $meta_query,
			)
		);

		if ( '' !== $filters['busca'] ) {
			$needle = strtolower( remove_accents( $filters['busca'] ) );
			$posts  = array_values(
				array_filter(
					$posts,
					static function ( WP_Post $p ) use ( $needle ): bool {
						$all_meta = get_post_meta( (int) $p->ID );
						$chunks   = array( $p->post_title, wp_strip_all_tags( $p->post_content ) );
						foreach ( $all_meta as $vals ) {
							foreach ( (array) $vals as $v ) {
								if ( is_scalar( $v ) ) {
									$chunks[] = (string) $v;
								}
							}
						}
						return str_contains( strtolower( remove_accents( implode( ' ', $chunks ) ) ), $needle );
					}
				)
			);
		}

		return $posts;
	}

	/**
	 * Render PNTP 2026 nested breadcrumbs using canonical `.pntp-breadcrumb`.
	 *
	 * @param array<int, array{label: string, url?: string}> $tail Trailing crumbs.
	 */
	public static function render_breadcrumbs( array $tail ): string {
		$prefix = wk_pntpe_get_url_prefix();
		$portal = '' !== $prefix ? home_url( '/' . $prefix . '/' ) : home_url( '/transparencia/' );
		$items  = array(
			array( 'label' => 'Início', 'url' => home_url( '/' ) ),
			array( 'label' => 'Transparência', 'url' => $portal ),
			array( 'label' => 'Poder Executivo', 'url' => $portal . '#dimensao-executivo' ),
		);
		foreach ( $tail as $t ) {
			$items[] = $t;
		}

		$last = count( $items ) - 1;
		ob_start();
		?>
		<nav class="pntp-breadcrumb" aria-label="Caminho de navegação">
			<ol>
				<?php foreach ( $items as $idx => $item ) : ?>
					<?php if ( $idx < $last && ! empty( $item['url'] ) ) : ?>
						<li><a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['label'] ); ?></a></li>
						<li aria-hidden="true">/</li>
					<?php else : ?>
						<li aria-current="page"><?php echo esc_html( $item['label'] ); ?></li>
					<?php endif; ?>
				<?php endforeach; ?>
			</ol>
		</nav>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render full public archive for an Executive dimension CPT.
	 */
	public static function render_archive( string $post_type ): string {
		$cfg         = self::get_dimension_config( $post_type );
		$filters     = self::get_filters_from_request( $post_type );
		$all_posts   = self::query_posts( $post_type, $filters );
		$archive_url = (string) get_post_type_archive_link( $post_type );
		$active_tab  = $cfg['tabs'][ $filters['visao'] ];

		$per_page     = 15;
		$total        = count( $all_posts );
		$total_pages  = max( 1, (int) ceil( $total / $per_page ) );
		$current_page = min( $filters['pagina'], $total_pages );
		$visible      = array_slice( $all_posts, ( $current_page - 1 ) * $per_page, $per_page );

		$kpis = self::build_kpis( $post_type, $filters['visao'], $all_posts );

		ob_start();
		?>
		<main class="pntp-shell wk-pntpe-view" data-pntpe-region="archive">
			<?php
			if ( function_exists( 'do_action' ) ) {
				do_action( 'pntp_importer_render_quickjump' );
			}
			echo self::render_breadcrumbs(
				array(
					array( 'label' => $cfg['title'], 'url' => $archive_url ),
					array( 'label' => $active_tab['label'] ),
				)
			); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render_breadcrumbs().
			?>

			<header class="pntp-page-head">
				<div class="pntp-page-head__main">
					<h1><?php echo esc_html( $cfg['title'] ); ?></h1>
					<p class="pntp-page-head__lead"><?php echo esc_html( $active_tab['desc'] ); ?></p>
				</div>
				<div class="pntp-page-head__actions">
					<a class="pntp-btn pntp-btn--primary pntp-btn--sm" href="<?php echo esc_url( WK_PNTPE_Exports::get_export_url( $post_type, 'csv', $filters ) ); ?>" data-no-pjax="1" aria-label="<?php echo esc_attr( 'Exportar CSV — ' . $active_tab['label'] ); ?>">Exportar CSV</a>
					<a class="pntp-btn pntp-btn--secondary pntp-btn--sm" href="<?php echo esc_url( WK_PNTPE_Exports::get_export_url( $post_type, 'json', $filters ) ); ?>" data-no-pjax="1" aria-label="<?php echo esc_attr( 'Exportar JSON — ' . $active_tab['label'] ); ?>">Exportar JSON</a>
				</div>
			</header>

			<nav class="pntp-tabs" aria-label="Submódulos de <?php echo esc_attr( $cfg['title'] ); ?>">
				<?php foreach ( $cfg['tabs'] as $slug => $tab ) : ?>
					<?php
					$is_active = ( $slug === $filters['visao'] );
					$tab_url   = $slug === $cfg['default_tab']
						? $archive_url
						: add_query_arg( 'visao', $slug, $archive_url );
					?>
					<a class="pntp-tab<?php echo $is_active ? ' is-active' : ''; ?>" href="<?php echo esc_url( $tab_url ); ?>"<?php echo $is_active ? ' aria-current="page"' : ''; ?>>
						<?php echo esc_html( $tab['label'] ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<form class="pntp-filters" method="get" action="<?php echo esc_url( $archive_url ); ?>">
				<?php if ( str_contains( $archive_url, 'post_type=' ) ) : ?>
					<input type="hidden" name="post_type" value="<?php echo esc_attr( $post_type ); ?>" />
				<?php endif; ?>
				<input type="hidden" name="visao" value="<?php echo esc_attr( $filters['visao'] ); ?>" />
				<div class="pntp-filters__row wk-pntpe-filters-row">
					<div class="pntp-field">
						<label for="wk-pntpe-busca">Pesquisa livre</label>
						<input id="wk-pntpe-busca" type="search" name="busca" value="<?php echo esc_attr( $filters['busca'] ); ?>" placeholder="Buscar por título, unidade, beneficiário, medicamento ou norma..." />
					</div>
					<div class="pntp-field">
						<label for="wk-pntpe-exercicio">Exercício</label>
						<input id="wk-pntpe-exercicio" type="number" name="exercicio" min="2015" max="2035" value="<?php echo esc_attr( $filters['exercicio'] ); ?>" placeholder="Todos" />
					</div>
					<div class="pntp-filters__actions">
						<button type="submit" class="pntp-btn pntp-btn--primary">Filtrar</button>
						<?php if ( '' !== $filters['busca'] || '' !== $filters['exercicio'] ) : ?>
							<a class="pntp-btn pntp-btn--secondary" href="<?php echo esc_url( add_query_arg( 'visao', $filters['visao'], $archive_url ) ); ?>">Limpar</a>
						<?php endif; ?>
					</div>
				</div>
			</form>

			<?php if ( ! empty( $kpis ) ) : ?>
				<section class="pntp-kpi-strip" aria-label="Indicadores de resumo">
					<?php foreach ( $kpis as $kpi ) : ?>
						<div class="pntp-kpi">
							<span class="pntp-kpi__label"><?php echo esc_html( $kpi['label'] ); ?></span>
							<strong class="pntp-kpi__value"><?php echo esc_html( $kpi['value'] ); ?></strong>
						</div>
					<?php endforeach; ?>
				</section>
			<?php endif; ?>

			<?php if ( empty( $visible ) ) : ?>
				<div class="pntp-empty" role="status">
					<strong>Nenhum registro encontrado para esta seleção.</strong>
					<p>Verifique os filtros aplicados ou consulte outra aba desta dimensão.</p>
				</div>
			<?php else : ?>
				<div class="pntp-table-wrap">
					<?php echo self::render_table( $post_type, $filters['visao'], $visible ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside render_table(). ?>
				</div>

				<?php if ( $total_pages > 1 ) : ?>
					<nav class="pntp-pagination" aria-label="Paginação">
						<?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
							<?php
							$p_url = add_query_arg(
								array_filter(
									array(
										'visao'     => $filters['visao'],
										'busca'     => $filters['busca'],
										'exercicio' => $filters['exercicio'],
										'pagina'    => $p > 1 ? $p : null,
									)
								),
								$archive_url
							);
							?>
							<?php if ( $p === $current_page ) : ?>
								<span class="page-numbers current" aria-current="page"><?php echo esc_html( (string) $p ); ?></span>
							<?php else : ?>
								<a class="page-numbers" href="<?php echo esc_url( $p_url ); ?>"><?php echo esc_html( (string) $p ); ?></a>
							<?php endif; ?>
						<?php endfor; ?>
					</nav>
				<?php endif; ?>
			<?php endif; ?>
		</main>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Build dynamic KPI cards for the current dimension/view.
	 *
	 * @param array<int, WP_Post> $posts Matching posts.
	 * @return array<int, array{label: string, value: string}>
	 */
	private static function build_kpis( string $post_type, string $visao, array $posts ): array {
		$kpis = array(
			array(
				'label' => 'Registros encontrados',
				'value' => (string) count( $posts ),
			),
		);

		if ( 'pntpe_renuncia' === $post_type && ! empty( $posts ) ) {
			$prev = 0.0;
			$real = 0.0;
			foreach ( $posts as $p ) {
				$prev += (float) wk_pntpe_get_field( 'valor_previsto', (int) $p->ID, 0 );
				$real += (float) wk_pntpe_get_field( 'valor_realizado', (int) $p->ID, 0 );
			}
			$kpis[] = array( 'label' => 'Total previsto / aprovado', 'value' => wk_pntpe_format_money( $prev ) );
			if ( $real > 0 ) {
				$kpis[] = array( 'label' => 'Total realizado', 'value' => wk_pntpe_format_money( $real ) );
			}
		} elseif ( 'pntpe_saude' === $post_type && 'estoques' === $visao && ! empty( $posts ) ) {
			$disp = 0;
			foreach ( $posts as $p ) {
				$sit = strtolower( (string) wk_pntpe_get_field( 'situacao', (int) $p->ID ) );
				if ( str_starts_with( $sit, 'dispon' ) ) {
					++$disp;
				}
			}
			$kpis[] = array( 'label' => 'Itens disponíveis', 'value' => (string) $disp );
		}

		return $kpis;
	}

	/**
	 * Render semantic table for each dimension/view using `.pntp-table`, `is-num`, and `data-label`.
	 *
	 * @param array<int, WP_Post> $posts Visible posts.
	 */
	private static function render_table( string $post_type, string $visao, array $posts ): string {
		ob_start();
		if ( 'pntpe_renuncia' === $post_type ) :
			$desc_col = 'cultura-esporte' === $visao ? 'Projeto / Benefício' : 'Espécie / Descrição';
			?>
			<table class="pntp-table">
				<thead>
					<tr>
						<th>Exercício</th>
						<th><?php echo esc_html( $desc_col ); ?></th>
						<th>Fundamentação legal</th>
						<th>Beneficiário</th>
						<th class="is-num">Previsto / Aprovado</th>
						<th class="is-num">Realizado</th>
						<th>Documento</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $posts as $post ) : ?>
						<?php
						$pid      = (int) $post->ID;
						$doc      = wk_pntpe_resolve_file_url( wk_pntpe_get_field( 'arquivo_documento', $pid ), (string) wk_pntpe_get_field( 'link_documento', $pid ) );
						$doc_ben  = wk_pntpe_mask_document( (string) wk_pntpe_get_field( 'cpf_cnpj_beneficiario', $pid ) );
						$ben_nome = wk_pntpe_mask_cpf( (string) wk_pntpe_get_field( 'beneficiario', $pid, '—' ) );
						?>
						<tr>
							<td data-label="Exercício"><?php echo esc_html( (string) wk_pntpe_get_field( 'exercicio', $pid, '—' ) ); ?></td>
							<td data-label="<?php echo esc_attr( $desc_col ); ?>"><a href="<?php echo esc_url( (string) get_permalink( $pid ) ); ?>"><strong><?php echo esc_html( wk_pntpe_mask_cpf( get_the_title( $pid ) ) ); ?></strong></a></td>
							<td data-label="Fundamentação legal"><?php echo esc_html( wk_pntpe_mask_cpf( (string) wk_pntpe_get_field( 'fundamentacao_legal', $pid, '—' ) ) ); ?></td>
							<td data-label="Beneficiário">
								<?php echo esc_html( $ben_nome ); ?>
								<?php if ( '' !== trim( $doc_ben ) ) : ?>
									<span class="wk-pntpe-doc-meta"><?php echo esc_html( $doc_ben ); ?></span>
								<?php endif; ?>
							</td>
							<td data-label="Previsto / Aprovado" class="is-num"><?php echo esc_html( wk_pntpe_format_money( wk_pntpe_get_field( 'valor_previsto', $pid ) ) ); ?></td>
							<td data-label="Realizado" class="is-num"><?php echo esc_html( wk_pntpe_format_money( wk_pntpe_get_field( 'valor_realizado', $pid ) ) ); ?></td>
							<td data-label="Documento"><?php echo '' !== $doc ? '<a class="wk-pntpe-doc-link" href="' . esc_url( $doc ) . '" target="_blank" rel="noopener noreferrer" data-no-pjax="1">PDF ↗</a>' : '—'; ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php
		elseif ( 'pntpe_saude' === $post_type ) :
			?>
			<table class="pntp-table">
				<thead>
					<tr>
						<th>Item / Título</th>
						<th>Unidade / Local</th>
						<th>Especialidade / Tipo</th>
						<th>Profissional / Protocolo</th>
						<th>Horário / Como obter</th>
						<th class="is-num">Qtd. / Posição</th>
						<th>Situação</th>
						<th>Atualização</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $posts as $post ) : ?>
						<?php
						$pid = (int) $post->ID;
						$sit = (string) wk_pntpe_get_field( 'situacao', $pid, '—' );
						$doc = wk_pntpe_resolve_file_url( wk_pntpe_get_field( 'arquivo_documento', $pid ), (string) wk_pntpe_get_field( 'link_documento', $pid ) );
						?>
						<tr>
							<td data-label="Item / Título">
								<a href="<?php echo esc_url( (string) get_permalink( $pid ) ); ?>"><strong><?php echo esc_html( wk_pntpe_mask_cpf( get_the_title( $pid ) ) ); ?></strong></a>
								<?php if ( '' !== $doc ) : ?>
									<span class="wk-pntpe-doc-meta"><a class="wk-pntpe-doc-link" href="<?php echo esc_url( $doc ); ?>" target="_blank" rel="noopener noreferrer" data-no-pjax="1">Ver documento PDF ↗</a></span>
								<?php endif; ?>
							</td>
							<td data-label="Unidade / Local"><?php echo esc_html( (string) wk_pntpe_get_field( 'unidade_saude', $pid, '—' ) ); ?></td>
							<td data-label="Especialidade / Tipo"><?php echo esc_html( (string) wk_pntpe_get_field( 'especialidade_tipo', $pid, '—' ) ); ?></td>
							<td data-label="Profissional / Protocolo"><?php echo esc_html( wk_pntpe_mask_cpf( (string) wk_pntpe_get_field( 'profissional_protocolo', $pid, '—' ) ) ); ?></td>
							<td data-label="Horário / Como obter"><?php echo esc_html( (string) wk_pntpe_get_field( 'horario_instrucoes', $pid, '—' ) ); ?></td>
							<td data-label="Qtd. / Posição" class="is-num"><?php echo esc_html( (string) wk_pntpe_get_field( 'quantidade_posicao', $pid, '—' ) ); ?></td>
							<td data-label="Situação"><span class="<?php echo esc_attr( self::get_status_badge_class( $sit ) ); ?>"><?php echo esc_html( $sit ); ?></span></td>
							<td data-label="Atualização"><?php echo esc_html( wk_pntpe_format_date( (string) wk_pntpe_get_field( 'data_referencia', $pid ) ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php
		else :
			?>
			<table class="pntp-table">
				<thead>
					<tr>
						<th>Exercício</th>
						<th>Item / Título</th>
						<th>Unidade / Segmento</th>
						<th>Protocolo / Membro</th>
						<th>Faixa etária / Critério / Cargo</th>
						<th>Posição / Mandato</th>
						<th>Situação</th>
						<th>Documento</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $posts as $post ) : ?>
						<?php
						$pid = (int) $post->ID;
						$sit = (string) wk_pntpe_get_field( 'situacao', $pid, '—' );
						$doc = wk_pntpe_resolve_file_url( wk_pntpe_get_field( 'arquivo_documento', $pid ), (string) wk_pntpe_get_field( 'link_documento', $pid ) );
						?>
						<tr>
							<td data-label="Exercício"><?php echo esc_html( (string) wk_pntpe_get_field( 'exercicio', $pid, '—' ) ); ?></td>
							<td data-label="Item / Título"><a href="<?php echo esc_url( (string) get_permalink( $pid ) ); ?>"><strong><?php echo esc_html( wk_pntpe_mask_cpf( get_the_title( $pid ) ) ); ?></strong></a></td>
							<td data-label="Unidade / Segmento"><?php echo esc_html( (string) wk_pntpe_get_field( 'unidade_segmento', $pid, '—' ) ); ?></td>
							<td data-label="Protocolo / Membro"><?php echo esc_html( wk_pntpe_mask_cpf( (string) wk_pntpe_get_field( 'identificacao_membro', $pid, '—' ) ) ); ?></td>
							<td data-label="Faixa etária / Critério / Cargo"><?php echo esc_html( (string) wk_pntpe_get_field( 'detalhe_criterio', $pid, '—' ) ); ?></td>
							<td data-label="Posição / Mandato"><?php echo esc_html( (string) wk_pntpe_get_field( 'posicao_mandato', $pid, '—' ) ); ?></td>
							<td data-label="Situação"><span class="<?php echo esc_attr( self::get_status_badge_class( $sit ) ); ?>"><?php echo esc_html( $sit ); ?></span></td>
							<td data-label="Documento"><?php echo '' !== $doc ? '<a class="wk-pntpe-doc-link" href="' . esc_url( $doc ) . '" target="_blank" rel="noopener noreferrer" data-no-pjax="1">PDF ↗</a>' : '—'; ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php
		endif;

		return (string) ob_get_clean();
	}

	/**
	 * Human-readable sentence-case labels for single-page metadata keys.
	 */
	private static function format_meta_label( string $key ): string {
		$map = array(
			'categoria_renuncia'     => 'Critério',
			'categoria_saude'        => 'Critério',
			'categoria_educacao'     => 'Critério',
			'exercicio'              => 'Exercício',
			'especie_beneficio'      => 'Espécie do benefício',
			'fundamentacao_legal'    => 'Fundamentação legal',
			'beneficiario'           => 'Beneficiário',
			'cpf_cnpj_beneficiario'  => 'CPF / CNPJ do beneficiário',
			'valor_previsto'         => 'Valor previsto / aprovado',
			'valor_realizado'        => 'Valor realizado',
			'nome_projeto'           => 'Projeto',
			'unidade_saude'          => 'Unidade de saúde',
			'especialidade_tipo'     => 'Especialidade / Tipo',
			'profissional_protocolo' => 'Profissional / Protocolo',
			'horario_instrucoes'     => 'Horário / Como obter',
			'quantidade_posicao'     => 'Quantidade / Posição',
			'unidade_segmento'       => 'Unidade / Segmento',
			'identificacao_membro'   => 'Protocolo / Membro',
			'detalhe_criterio'       => 'Critério / Detalhe',
			'posicao_mandato'        => 'Posição / Mandato',
			'situacao'               => 'Situação',
			'data_referencia'        => 'Data de referência',
		);

		return $map[ $key ] ?? ucfirst( str_replace( '_', ' ', $key ) );
	}

	/**
	 * Render single record page for Executive CPTs using `.pntp-shell--detail` and `.pntp-detail-sheet`.
	 */
	public static function render_single( int $post_id ): string {
		$pt           = (string) get_post_type( $post_id );
		$cfg          = self::get_dimension_config( $pt );
		$archive_url  = (string) get_post_type_archive_link( $pt );
		$doc          = wk_pntpe_resolve_file_url( wk_pntpe_get_field( 'arquivo_documento', $post_id ), (string) wk_pntpe_get_field( 'link_documento', $post_id ) );
		$masked_title = wk_pntpe_mask_cpf( get_the_title( $post_id ) );
		$content      = (string) get_post_field( 'post_content', $post_id );

		$meta      = get_post_meta( $post_id );
		$meta_rows = array();
		foreach ( $meta as $k => $vals ) {
			if ( str_starts_with( $k, '_' ) || in_array( $k, array( 'external_id', 'external_source', 'arquivo_documento', 'link_documento' ), true ) ) {
				continue;
			}
			$v = is_array( $vals ) ? (string) ( $vals[0] ?? '' ) : (string) $vals;
			if ( '' === trim( $v ) ) {
				continue;
			}
			$is_money = in_array( $k, array( 'valor_previsto', 'valor_realizado' ), true );
			if ( 'cpf_cnpj_beneficiario' === $k ) {
				$display = wk_pntpe_mask_document( $v );
			} elseif ( $is_money ) {
				$display = wk_pntpe_format_money( $v );
			} elseif ( 'data_referencia' === $k ) {
				$display = wk_pntpe_format_date( $v );
			} else {
				$display = wk_pntpe_mask_cpf( $v );
			}
			$meta_rows[] = array(
				'label'    => self::format_meta_label( $k ),
				'value'    => $display,
				'is_money' => $is_money,
			);
		}

		ob_start();
		?>
		<main class="pntp-shell pntp-shell--detail wk-pntpe-view">
			<?php
			if ( function_exists( 'do_action' ) ) {
				do_action( 'pntp_importer_render_quickjump' );
			}
			echo self::render_breadcrumbs(
				array(
					array( 'label' => $cfg['title'], 'url' => $archive_url ),
					array( 'label' => $masked_title ),
				)
			); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render_breadcrumbs().
			?>

			<header class="pntp-page-head">
				<div class="pntp-page-head__main">
					<h1><?php echo esc_html( $masked_title ); ?></h1>
					<p class="pntp-page-head__lead"><?php echo esc_html( $cfg['title'] ); ?></p>
				</div>
				<?php if ( '' !== $doc ) : ?>
					<div class="pntp-page-head__actions">
						<a class="pntp-btn pntp-btn--primary" href="<?php echo esc_url( $doc ); ?>" target="_blank" rel="noopener noreferrer">Baixar documento PDF ↗</a>
					</div>
				<?php endif; ?>
			</header>

			<article class="pntp-detail-sheet">
				<?php if ( '' !== trim( $content ) ) : ?>
					<section class="pntp-detail-section">
						<h2>Descrição</h2>
						<div class="wk-pntpe-detail-content">
							<?php echo wk_pntpe_mask_cpf_in_html( wp_kses_post( wpautop( $content ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized by wp_kses_post before text-node-only CPF masking. ?>
						</div>
					</section>
				<?php endif; ?>

				<?php if ( ! empty( $meta_rows ) ) : ?>
					<section class="pntp-detail-section">
						<h2>Detalhamento do registro</h2>
						<dl class="pntp-dl">
							<?php foreach ( $meta_rows as $row ) : ?>
								<div class="pntp-dl__item">
									<dt><?php echo esc_html( $row['label'] ); ?></dt>
									<dd<?php echo $row['is_money'] ? ' class="pntp-money"' : ''; ?>><?php echo esc_html( $row['value'] ); ?></dd>
								</div>
							<?php endforeach; ?>
						</dl>
					</section>
				<?php endif; ?>

				<div class="pntp-detail-actions">
					<?php if ( '' !== $doc ) : ?>
						<a class="pntp-btn pntp-btn--primary" href="<?php echo esc_url( $doc ); ?>" target="_blank" rel="noopener noreferrer">Baixar documento PDF ↗</a>
					<?php endif; ?>
					<a class="pntp-btn pntp-btn--secondary pntp-btn--back" href="<?php echo esc_url( $archive_url ); ?>">← Voltar para <?php echo esc_html( $cfg['title'] ); ?></a>
				</div>
			</article>
		</main>
		<?php
		return (string) ob_get_clean();
	}
}
