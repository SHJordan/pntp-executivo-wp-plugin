<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase {

	public function test_prefixed_slug_uses_transparencia_default(): void {
		$this->assertSame( 'transparencia/saude', wk_pntpe_prefixed_slug( 'saude' ) );
		$this->assertSame( 'transparencia/renuncia-de-receita', wk_pntpe_prefixed_slug( 'renuncia-de-receita' ) );
		$this->assertSame( 'transparencia/educacao-assistencia-social', wk_pntpe_prefixed_slug( 'educacao-assistencia-social' ) );
	}

	public function test_csv_safe_value_guards_formulas_and_preserves_negative_numbers(): void {
		$this->assertSame( "'=CMD()", wk_pntpe_csv_safe_value( '=CMD()' ) );
		$this->assertSame( "'+1+1", wk_pntpe_csv_safe_value( '+1+1' ) );
		$this->assertSame( '-1.999,45', wk_pntpe_csv_safe_value( '-1.999,45' ) );
		$this->assertSame( '***.456.789-**', wk_pntpe_csv_safe_value( '123.456.789-01' ) );
		$this->assertSame( '20260001234', wk_pntpe_csv_safe_value( '20260001234' ) );
	}

	public function test_format_money_and_date(): void {
		$this->assertSame( 'R$ 15.250,50', wk_pntpe_format_money( 15250.5 ) );
		$this->assertSame( '20/07/2026', wk_pntpe_format_date( '2026-07-20' ) );
		$this->assertSame( '20/07/2026', wk_pntpe_format_date( '20260720' ) );
	}

	public function test_mask_document_protects_formatted_and_bare_cpf_but_preserves_cnpj(): void {
		$this->assertSame( '***.456.789-**', wk_pntpe_mask_document( '123.456.789-01' ) );
		$this->assertSame( '***.456.789-**', wk_pntpe_mask_document( '12345678901' ) );
		$this->assertSame( 'CPF ***.456.789-**', wk_pntpe_mask_cpf( 'CPF 12345678901' ) );
		$this->assertSame( '20260001234', wk_pntpe_mask_cpf( '20260001234' ) );
		$this->assertSame( '12.345.678/0001-99', wk_pntpe_mask_document( '12.345.678/0001-99' ) );
		$this->assertSame( '12345678000199', wk_pntpe_mask_document( '12345678000199' ) );
		$this->assertSame(
			'<p>Beneficiário ***.456.789-** <a href="/docs/123.456.789-01.pdf">PDF</a></p>',
			wk_pntpe_mask_cpf_in_html( '<p>Beneficiário 123.456.789-01 <a href="/docs/123.456.789-01.pdf">PDF</a></p>' )
		);
		$this->assertSame(
			'<p><strong>CPF:</strong> ***.456.789-**</p>',
			wk_pntpe_mask_cpf_in_html( '<p><strong>CPF:</strong> 12345678901</p>' )
		);
	}

	public function test_dimension_configs_cover_all_14_executive_criteria(): void {
		$ren = WK_PNTPE_Public_Renderer::get_dimension_config( 'pntpe_renuncia' );
		$sau = WK_PNTPE_Public_Renderer::get_dimension_config( 'pntpe_saude' );
		$edu = WK_PNTPE_Public_Renderer::get_dimension_config( 'pntpe_educacao' );

		$this->assertSame( array( 'desoneracoes', 'valores', 'beneficiarios', 'cultura-esporte' ), array_keys( $ren['tabs'] ) );
		$this->assertSame( array( 'planos', 'servicos', 'regulacao', 'medicamentos', 'estoques', 'conselho' ), array_keys( $sau['tabs'] ) );
		$this->assertSame( array( 'plano-educacao', 'creches', 'conselho-fundeb', 'conselho-assistencia' ), array_keys( $edu['tabs'] ) );
	}

	public function test_get_filters_supports_visao_todos_only_when_allowed(): void {
		$_GET['visao'] = 'todos';
		$public        = WK_PNTPE_Public_Renderer::get_filters_from_request( 'pntpe_renuncia', false );
		$export        = WK_PNTPE_Public_Renderer::get_filters_from_request( 'pntpe_renuncia', true );
		unset( $_GET['visao'] );

		$this->assertSame( 'desoneracoes', $public['visao'] );
		$this->assertSame( 'todos', $export['visao'] );
	}

	public function test_csv_columns_are_defined_for_empty_set_exports(): void {
		$this->assertSame( array( 'titulo', 'criterio', 'exercicio', 'especie_beneficio', 'fundamentacao_legal', 'beneficiario', 'cpf_cnpj', 'valor_previsto', 'valor_realizado', 'nome_projeto', 'documento_url' ), WK_PNTPE_Exports::get_csv_columns( 'pntpe_renuncia' ) );
		$this->assertSame( array( 'titulo', 'criterio', 'exercicio', 'unidade_saude', 'especialidade_tipo', 'profissional_protocolo', 'horario_instrucoes', 'quantidade_posicao', 'situacao', 'data_referencia', 'documento_url' ), WK_PNTPE_Exports::get_csv_columns( 'pntpe_saude' ) );
		$this->assertSame( array( 'titulo', 'criterio', 'exercicio', 'unidade_segmento', 'identificacao_membro', 'detalhe_criterio', 'posicao_mandato', 'situacao', 'data_referencia', 'documento_url' ), WK_PNTPE_Exports::get_csv_columns( 'pntpe_educacao' ) );
	}
}
