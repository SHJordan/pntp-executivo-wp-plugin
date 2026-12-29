<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class DesignSystemTest extends TestCase {

	protected function setUp(): void {
		WK_PNTPE_Test_State::reset();
		$_GET = array();
	}

	protected function tearDown(): void {
		$_GET = array();
	}

	public function test_enqueue_assets_declares_conditional_wk_pntp_ds_dependency(): void {
		// Case 1: wk-pntp-ds NOT registered -> enqueues lightweight standalone fallback.
		WK_PNTPE_Public_Renderer::enqueue_assets();
		$this->assertArrayHasKey( WK_PNTPE_Public_Renderer::STANDALONE_FALLBACK_HANDLE, WK_PNTPE_Test_State::$enqueued_styles );
		$this->assertArrayHasKey( WK_PNTPE_Public_Renderer::PUBLIC_STYLE_HANDLE, WK_PNTPE_Test_State::$enqueued_styles );
		$this->assertSame(
			array( WK_PNTPE_Public_Renderer::STANDALONE_FALLBACK_HANDLE ),
			WK_PNTPE_Test_State::$enqueued_styles[ WK_PNTPE_Public_Renderer::PUBLIC_STYLE_HANDLE ]['deps']
		);
		$this->assertFileExists( dirname( __DIR__ ) . '/assets/css/standalone-fallback.css' );

		// Case 2: wk-pntp-ds registered -> declares dependency on wk-pntp-ds and skips standalone fallback.
		WK_PNTPE_Test_State::reset();
		WK_PNTPE_Test_State::$registered_styles[] = 'wk-pntp-ds';
		WK_PNTPE_Public_Renderer::enqueue_assets();
		$this->assertArrayNotHasKey( WK_PNTPE_Public_Renderer::STANDALONE_FALLBACK_HANDLE, WK_PNTPE_Test_State::$enqueued_styles );
		$this->assertSame(
			array( 'wk-pntp-ds' ),
			WK_PNTPE_Test_State::$enqueued_styles[ WK_PNTPE_Public_Renderer::PUBLIC_STYLE_HANDLE ]['deps']
		);
		$this->assertArrayHasKey( WK_PNTPE_Public_Renderer::PUBLIC_SCRIPT_HANDLE, WK_PNTPE_Test_State::$enqueued_scripts );

		// Bootstrap hooks wp_enqueue_scripts at priority 20 (after Core priority 10).
		$bootstrap_src = (string) file_get_contents( dirname( __DIR__ ) . '/pntp-executivo.php' );
		$this->assertStringContainsString( "array( 'WK_PNTPE_Public_Renderer', 'enqueue_assets' )", $bootstrap_src );
		$this->assertMatchesRegularExpression( '/wp_enqueue_scripts[\s\S]*20\s*\)/', $bootstrap_src );
	}

	public function test_public_css_follows_ds_contracts_a11y_high_contrast_mobile_and_print(): void {
		$css_path = dirname( __DIR__ ) . '/assets/css/public.css';
		$this->assertFileExists( $css_path );
		$css = (string) file_get_contents( $css_path );

		// Dramatic reduction vs legacy 8,506 B stylesheet.
		$this->assertLessThan( 4600, strlen( $css ) );
		$this->assertStringContainsString( '.pntp-table-wrap) { width: 100%; overflow-x: auto;', $css );

		// Never redeclares Core institutional primary token; zero 999px pills; zero uppercase micro-labels.
		$this->assertDoesNotMatchRegularExpression( '/--pntp-primary\s*:/', $css );
		$this->assertDoesNotMatchRegularExpression( '/border-radius\s*:\s*999px/', $css );
		$this->assertDoesNotMatchRegularExpression( '/text-transform\s*:\s*uppercase/i', $css );

		// Minimal :where(...) standalone fallback & table link button-contrast guard.
		$this->assertStringContainsString( ':where(.wk-pntpe-view', $css );
		$this->assertStringContainsString( '.pntp-table a:not(.pntp-btn)', $css );

		// Accessibility: keyboard focus ring, High Contrast AAA overrides, reduced motion, mobile <= 640px, print.
		$this->assertStringContainsString( ':focus-visible', $css );
		$this->assertStringContainsString( 'html.wk-pntp-high-contrast', $css );
		$this->assertMatchesRegularExpression( '/html\.wk-pntp-high-contrast[^{]*\.pntp-breadcrumb\s+\[aria-current="page"\][^{]*\{[^}]*color\s*:\s*#ffffff/i', $css );
		$this->assertMatchesRegularExpression( '/html\.wk-pntp-high-contrast[^{]*td\[data-label\]::before[^{]*\{[^}]*color\s*:\s*#ffff00/i', $css );
		$this->assertStringContainsString( '@media (prefers-reduced-motion: reduce)', $css );
		$this->assertStringContainsString( '@media (max-width: 640px)', $css );

		$print_pos = strpos( $css, '@media print' );
		$this->assertNotFalse( $print_pos );
		$print_block = substr( $css, $print_pos );
		foreach ( array( '.wk-pntpe-progress-bar', '.pntp-quickjump-bar', '.pntp-tabs', '.pntp-filters', '.pntp-page-head__actions', '.pntp-pagination', 'display: none !important;', 'overflow: visible !important;' ) as $needle ) {
			$this->assertStringContainsString( $needle, $print_block );
		}
		$this->assertMatchesRegularExpression( '/html\.wk-pntp-high-contrast[^{]*\.pntp-badge[^{]*\{[^}]*background\s*:\s*#000000[^}]*color\s*:\s*#ffff00/i', $css );
	}

	public function test_archive_renders_editorial_ds_markup_for_all_three_dimensions_with_pagination(): void {
		// Seed 16 Renúncia records so pagination triggers too.
		for ( $i = 1; $i <= 16; $i++ ) {
			WK_PNTPE_Test_State::add_post(
				100 + $i,
				'pntpe_renuncia',
				"Isenção IPTU nº {$i}/2026",
				array(
					'categoria_renuncia'    => 'desoneracoes',
					'exercicio'             => '2026',
					'fundamentacao_legal'   => 'Lei Municipal nº 1.234/2025',
					'beneficiario'          => 'João da Silva 123.456.789-01',
					'cpf_cnpj_beneficiario' => '12345678901',
					'valor_previsto'        => '15000.50',
					'valor_realizado'       => '12000.00',
					'link_documento'        => 'https://example.org/docs/renuncia.pdf',
				)
			);
		}
		WK_PNTPE_Test_State::add_post(
			201,
			'pntpe_saude',
			'Dipirona 500mg — Farmácia Central',
			array(
				'categoria_saude'        => 'estoques',
				'exercicio'              => '2026',
				'unidade_saude'          => 'Farmácia Municipal Central',
				'especialidade_tipo'     => 'Analgésico',
				'profissional_protocolo' => 'REMUME-001',
				'horario_instrucoes'     => '08h às 17h com receita',
				'quantidade_posicao'     => '450',
				'situacao'               => 'Disponível',
				'data_referencia'        => '2026-03-15',
				'link_documento'         => 'https://example.org/docs/estoque.pdf',
			)
		);
		WK_PNTPE_Test_State::add_post(
			301,
			'pntpe_educacao',
			'Fila de Creche — Protocolo 2026-0042',
			array(
				'categoria_educacao'   => 'creches',
				'exercicio'            => '2026',
				'unidade_segmento'     => 'CMEI Pequeno Príncipe',
				'identificacao_membro' => 'Protocolo 2026-0042',
				'detalhe_criterio'     => 'Berçário I · Prioridade social',
				'posicao_mandato'      => '3º',
				'situacao'             => 'Aguardando vaga',
				'link_documento'       => 'https://example.org/docs/creches.pdf',
			)
		);

		WK_PNTPE_Test_State::$action_callbacks['pntp_importer_render_quickjump'] = static function (): void {
			echo '<div class="pntp-quickjump-bar pntp-quickjump-bar--inline"></div>';
		};

		// 1. Renúncia (Dim. 16) with pagination & currency is-num.
		$ren_html = WK_PNTPE_Public_Renderer::render_archive( 'pntpe_renuncia' );
		$this->assertArchiveEditorialContract( $ren_html );
		$this->assertStringContainsString( 'class="pntp-pagination"', $ren_html );
		$this->assertStringContainsString( 'class="page-numbers current"', $ren_html );
		$this->assertStringContainsString( 'data-label="Previsto / Aprovado" class="is-num"', $ren_html );
		$this->assertStringContainsString( 'data-label="Realizado" class="is-num"', $ren_html );
		$this->assertStringContainsString( '***.456.789-**', $ren_html );
		$this->assertStringNotContainsString( '123.456.789-01', $ren_html );

		// 2. Saúde (Dim. 18) with semantic .pntp-badge--ok & is-num.
		$_GET['visao'] = 'estoques';
		$sau_html      = WK_PNTPE_Public_Renderer::render_archive( 'pntpe_saude' );
		$this->assertArchiveEditorialContract( $sau_html );
		$this->assertStringContainsString( 'class="pntp-badge pntp-badge--ok"', $sau_html );
		$this->assertStringContainsString( 'data-label="Qtd. / Posição" class="is-num"', $sau_html );

		// 3. Educação (Dim. 19) with semantic .pntp-badge--warn.
		$_GET['visao'] = 'creches';
		$edu_html      = WK_PNTPE_Public_Renderer::render_archive( 'pntpe_educacao' );
		$this->assertArchiveEditorialContract( $edu_html );
		$this->assertStringContainsString( 'class="pntp-badge pntp-badge--warn"', $edu_html );
	}

	public function test_archive_empty_state_uses_canonical_pntp_empty(): void {
		$html = WK_PNTPE_Public_Renderer::render_archive( 'pntpe_saude' );
		$this->assertStringContainsString( 'class="pntp-empty"', $html );
		$this->assertStringNotContainsString( 'wk-pntpe-empty', $html );
	}

	public function test_single_renders_detail_sheet_dl_quickjump_and_masks_cpf(): void {
		WK_PNTPE_Test_State::add_post(
			401,
			'pntpe_renuncia',
			'Incentivo Cultural — CPF 123.456.789-01',
			array(
				'exercicio'             => '2026',
				'beneficiario'          => 'Maria Oliveira',
				'cpf_cnpj_beneficiario' => '12345678901',
				'valor_previsto'        => '25000.00',
				'data_referencia'       => '2026-04-10',
				'link_documento'        => 'https://example.org/docs/cultura.pdf',
			),
			'Beneficiário 123.456.789-01 aprovado via <strong onclick="alert(1)">edital</strong>.<script>alert("xss")</script>'
		);
		WK_PNTPE_Test_State::$action_callbacks['pntp_importer_render_quickjump'] = static function (): void {
			echo '<div class="pntp-quickjump-bar pntp-quickjump-bar--inline"></div>';
		};

		$html = WK_PNTPE_Public_Renderer::render_single( 401 );

		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringNotContainsString( 'onclick=', $html );
		$this->assertStringContainsString( '<strong>edital</strong>', $html );

		$this->assertStringContainsString( 'class="pntp-shell pntp-shell--detail wk-pntpe-view"', $html );
		$this->assertStringContainsString( 'class="pntp-breadcrumb"', $html );
		$this->assertStringContainsString( 'class="pntp-page-head"', $html );
		$this->assertStringContainsString( 'class="pntp-detail-sheet"', $html );
		$this->assertStringContainsString( 'class="pntp-detail-section"', $html );
		$this->assertStringContainsString( 'class="pntp-dl"', $html );
		$this->assertStringContainsString( 'class="pntp-dl__item"', $html );
		$this->assertStringContainsString( 'class="pntp-money"', $html );
		$this->assertStringContainsString( 'class="pntp-detail-actions"', $html );
		$this->assertStringContainsString( 'pntp-btn--back', $html );
		$this->assertLessThan( strpos( $html, 'class="pntp-breadcrumb"' ), strpos( $html, 'pntp-quickjump-bar--inline' ) );
		$this->assertStringContainsString( '***.456.789-**', $html );
		$this->assertStringNotContainsString( '123.456.789-01', $html );
		$this->assertStringNotContainsString( 'wk-pntpe-hero', $html );
		$this->assertStringNotContainsString( 'wk-pntpe-kicker', $html );
		$this->assertDoesNotMatchRegularExpression( '/\bstyle\s*=/i', $html );
	}

	public function test_status_badge_class_prioritizes_negative_prefixes_over_positive_substrings(): void {
		$this->assertSame( 'pntp-badge pntp-badge--ok', WK_PNTPE_Public_Renderer::get_status_badge_class( 'Disponível' ) );
		$this->assertSame( 'pntp-badge pntp-badge--danger', WK_PNTPE_Public_Renderer::get_status_badge_class( 'Indisponível' ) );
		$this->assertSame( 'pntp-badge pntp-badge--danger', WK_PNTPE_Public_Renderer::get_status_badge_class( 'Não disponível' ) );
		$this->assertSame( 'pntp-badge pntp-badge--danger', WK_PNTPE_Public_Renderer::get_status_badge_class( 'Não atendido' ) );
		$this->assertSame( 'pntp-badge pntp-badge--neutral', WK_PNTPE_Public_Renderer::get_status_badge_class( 'Não concluído' ) );
		$this->assertSame( 'pntp-badge pntp-badge--neutral', WK_PNTPE_Public_Renderer::get_status_badge_class( 'Não homologado' ) );
		$this->assertSame( 'pntp-badge pntp-badge--neutral', WK_PNTPE_Public_Renderer::get_status_badge_class( 'Não vigente' ) );
		$this->assertSame( 'pntp-badge pntp-badge--ok', WK_PNTPE_Public_Renderer::get_status_badge_class( 'Ativo' ) );
		$this->assertSame( 'pntp-badge pntp-badge--danger', WK_PNTPE_Public_Renderer::get_status_badge_class( 'Inativo' ) );
		$this->assertSame( 'pntp-badge pntp-badge--danger', WK_PNTPE_Public_Renderer::get_status_badge_class( 'Irregular' ) );
		$this->assertSame( 'pntp-badge pntp-badge--warn', WK_PNTPE_Public_Renderer::get_status_badge_class( 'Aguardando vaga' ) );
		$this->assertSame( 'pntp-badge pntp-badge--neutral', WK_PNTPE_Public_Renderer::get_status_badge_class( '—' ) );
	}

	public function test_archive_filters_exclude_drafts_other_tabs_and_honor_custom_url_prefix(): void {
		WK_PNTPE_Test_State::$options['wk_pntp_url_prefix'] = 'portal-transparencia';
		WK_PNTPE_Test_State::add_post(
			501,
			'pntpe_saude',
			'Dipirona 500mg — Publicado 2026',
			array( 'categoria_saude' => 'estoques', 'exercicio' => '2026', 'situacao' => 'Disponível' )
		);
		WK_PNTPE_Test_State::add_post(
			502,
			'pntpe_saude',
			'Dipirona Rascunho — Nao Deve Aparecer',
			array( 'categoria_saude' => 'estoques', 'exercicio' => '2026', 'situacao' => 'Disponível' ),
			'',
			'draft'
		);
		WK_PNTPE_Test_State::add_post(
			503,
			'pntpe_saude',
			'Plano de Saude Outra Aba',
			array( 'categoria_saude' => 'planos', 'exercicio' => '2026', 'situacao' => 'Vigente' )
		);
		WK_PNTPE_Test_State::add_post(
			504,
			'pntpe_saude',
			'Dipirona 2024 Outro Exercicio',
			array( 'categoria_saude' => 'estoques', 'exercicio' => '2024', 'situacao' => 'Não disponível' )
		);

		$_GET['visao']     = 'estoques';
		$_GET['exercicio'] = '2026';
		$html              = WK_PNTPE_Public_Renderer::render_archive( 'pntpe_saude' );

		$this->assertStringContainsString( 'Dipirona 500mg — Publicado 2026', $html );
		$this->assertStringNotContainsString( 'Dipirona Rascunho — Nao Deve Aparecer', $html );
		$this->assertStringNotContainsString( 'Plano de Saude Outra Aba', $html );
		$this->assertStringNotContainsString( 'Dipirona 2024 Outro Exercicio', $html );
		$this->assertStringContainsString( '/portal-transparencia/saude/', $html );
	}

	public function test_pjax_js_supports_canonical_ds_selectors(): void {
		$js = (string) file_get_contents( dirname( __DIR__ ) . '/assets/js/public.js' );
		$this->assertStringContainsString( '[data-pntpe-region="archive"]', $js );
		$this->assertStringContainsString( '.pntp-tabs', $js );
		$this->assertStringContainsString( '.pntp-pagination', $js );
		$this->assertStringContainsString( '.pntp-filters', $js );
		$this->assertStringContainsString( 'root.contains(form)', $js );
	}

	private function assertArchiveEditorialContract( string $html ): void {
		$this->assertStringContainsString( 'class="pntp-shell wk-pntpe-view" data-pntpe-region="archive"', $html );
		$this->assertStringContainsString( 'class="pntp-breadcrumb"', $html );
		$this->assertStringContainsString( 'class="pntp-page-head"', $html );
		$this->assertStringContainsString( 'class="pntp-page-head__lead"', $html );
		$this->assertStringContainsString( 'class="pntp-page-head__actions"', $html );
		$this->assertStringContainsString( 'class="pntp-tabs"', $html );
		$this->assertStringContainsString( 'class="pntp-tab is-active"', $html );
		$this->assertStringContainsString( 'class="pntp-filters"', $html );
		$this->assertStringContainsString( 'class="pntp-kpi-strip"', $html );
		$this->assertStringContainsString( 'class="pntp-kpi"', $html );
		$this->assertStringContainsString( 'class="pntp-table-wrap"', $html );
		$this->assertStringContainsString( 'class="pntp-table"', $html );
		$this->assertStringContainsString( 'data-no-pjax="1"', $html );

		// Quick-jump hook renders right above breadcrumb.
		$qj_pos = strpos( $html, 'pntp-quickjump-bar--inline' );
		$bc_pos = strpos( $html, 'class="pntp-breadcrumb"' );
		$this->assertNotFalse( $qj_pos );
		$this->assertNotFalse( $bc_pos );
		$this->assertLessThan( $bc_pos, $qj_pos );

		// Every <td> must carry a non-empty data-label for mobile card reflow.
		preg_match_all( '/<td\b[^>]*>/', $html, $tds );
		$this->assertNotEmpty( $tds[0] );
		foreach ( $tds[0] as $td_tag ) {
			$this->assertMatchesRegularExpression( '/data-label="[^"]+"/', $td_tag );
		}

		// Zero legacy blue hero, ALL CAPS kicker, legacy badge pills, or inline styles.
		$this->assertStringNotContainsString( 'wk-pntpe-hero', $html );
		$this->assertStringNotContainsString( 'wk-pntpe-kicker', $html );
		$this->assertStringNotContainsString( 'wk-pntpe-kpi-bar', $html );
		$this->assertStringNotContainsString( 'wk-pntpe-badge', $html );
		$this->assertDoesNotMatchRegularExpression( '/\bstyle\s*=/i', $html );
	}
}
