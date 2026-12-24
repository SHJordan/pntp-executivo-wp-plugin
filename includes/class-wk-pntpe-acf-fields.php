<?php
/**
 * ACF / SCF field group definitions for PNTP Executivo (Dimensões 16, 18 e 19).
 *
 * @package PNTP_Executivo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WK_PNTPE_ACF_Fields {

	public static function init(): void {
		add_action( 'acf/init', array( __CLASS__, 'register_field_groups' ) );
	}

	public static function register_field_groups(): void {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}

		// Dimensão 16 — Renúncia de Receita (16.1 a 16.4).
		acf_add_local_field_group(
			array(
				'key'      => 'group_pntpe_renuncia',
				'title'    => 'Dados da Renúncia de Receita (PNTP Dim. 16)',
				'fields'   => array(
					array(
						'key'     => 'field_pntpe_renuncia_categoria',
						'label'   => 'Submódulo / Critério PNTP',
						'name'    => 'categoria_renuncia',
						'type'    => 'select',
						'choices' => array(
							'desoneracoes'    => '16.1 Desonerações Tributárias e Fundamentação Legal',
							'valores'         => '16.2 Valores Previstos e Realizados das Renúncias',
							'beneficiarios'   => '16.3 Beneficiários de Desonerações Tributárias',
							'cultura-esporte' => '16.4 Projetos de Incentivo à Cultura e Esporte',
						),
					),
					array( 'key' => 'field_pntpe_renuncia_exercicio', 'label' => 'Exercício (Ano)', 'name' => 'exercicio', 'type' => 'number' ),
					array( 'key' => 'field_pntpe_renuncia_especie', 'label' => 'Espécie / Tipo de Benefício', 'name' => 'especie_beneficio', 'type' => 'text' ),
					array( 'key' => 'field_pntpe_renuncia_fundamento', 'label' => 'Fundamentação Legal Individualizada (16.1)', 'name' => 'fundamentacao_legal', 'type' => 'text' ),
					array( 'key' => 'field_pntpe_renuncia_beneficiario', 'label' => 'Beneficiário (16.3 / 16.4)', 'name' => 'beneficiario', 'type' => 'text' ),
					array( 'key' => 'field_pntpe_renuncia_doc', 'label' => 'CPF / CNPJ do Beneficiário', 'name' => 'cpf_cnpj_beneficiario', 'type' => 'text' ),
					array( 'key' => 'field_pntpe_renuncia_previsto', 'label' => 'Valor Previsto / Aprovado (R$)', 'name' => 'valor_previsto', 'type' => 'number' ),
					array( 'key' => 'field_pntpe_renuncia_realizado', 'label' => 'Valor Realizado (R$)', 'name' => 'valor_realizado', 'type' => 'number' ),
					array( 'key' => 'field_pntpe_renuncia_projeto', 'label' => 'Nome do Projeto Cultural/Esportivo (16.4)', 'name' => 'nome_projeto', 'type' => 'text' ),
					array( 'key' => 'field_pntpe_renuncia_arquivo', 'label' => 'Norma / Documento PDF', 'name' => 'arquivo_documento', 'type' => 'file', 'return_format' => 'array' ),
					array( 'key' => 'field_pntpe_renuncia_link', 'label' => 'Link Externo do Documento', 'name' => 'link_documento', 'type' => 'url' ),
				),
				'location' => array(
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'pntpe_renuncia',
						),
					),
				),
			)
		);

		// Dimensão 18 — Saúde (18.1 a 18.6).
		acf_add_local_field_group(
			array(
				'key'      => 'group_pntpe_saude',
				'title'    => 'Dados de Transparência na Saúde (PNTP Dim. 18)',
				'fields'   => array(
					array(
						'key'     => 'field_pntpe_saude_categoria',
						'label'   => 'Submódulo / Critério PNTP',
						'name'    => 'categoria_saude',
						'type'    => 'select',
						'choices' => array(
							'planos'       => '18.1 Plano de Saúde, PAS e Relatório de Gestão (RAG)',
							'servicos'     => '18.2 Serviços, Horários, Profissionais e Especialidades',
							'regulacao'    => '18.3 Lista de Espera de Regulação (Consultas/Exames)',
							'medicamentos' => '18.4 Lista de Medicamentos SUS (REMUME / Alto Custo)',
							'estoques'     => '18.5 Estoques de Medicamentos das Farmácias Públicas',
							'conselho'     => '18.6 Conselho Municipal de Saúde',
						),
					),
					array( 'key' => 'field_pntpe_saude_exercicio', 'label' => 'Exercício (Ano)', 'name' => 'exercicio', 'type' => 'number' ),
					array( 'key' => 'field_pntpe_saude_unidade', 'label' => 'Unidade / Farmácia / Local', 'name' => 'unidade_saude', 'type' => 'text' ),
					array( 'key' => 'field_pntpe_saude_especialidade', 'label' => 'Especialidade / Tipo / Princípio Ativo', 'name' => 'especialidade_tipo', 'type' => 'text' ),
					array( 'key' => 'field_pntpe_saude_profissional', 'label' => 'Profissional / Membro / Protocolo (LGPD)', 'name' => 'profissional_protocolo', 'type' => 'text' ),
					array( 'key' => 'field_pntpe_saude_horario', 'label' => 'Horário / Critério / Como Obter', 'name' => 'horario_instrucoes', 'type' => 'text' ),
					array( 'key' => 'field_pntpe_saude_quantidade', 'label' => 'Quantidade / Posição na Fila', 'name' => 'quantidade_posicao', 'type' => 'text' ),
					array( 'key' => 'field_pntpe_saude_situacao', 'label' => 'Situação / Classificação', 'name' => 'situacao', 'type' => 'text' ),
					array( 'key' => 'field_pntpe_saude_data', 'label' => 'Data de Referência / Atualização', 'name' => 'data_referencia', 'type' => 'date_picker', 'return_format' => 'Y-m-d' ),
					array( 'key' => 'field_pntpe_saude_arquivo', 'label' => 'Documento / Ata / Plano PDF', 'name' => 'arquivo_documento', 'type' => 'file', 'return_format' => 'array' ),
					array( 'key' => 'field_pntpe_saude_link', 'label' => 'Link Externo', 'name' => 'link_documento', 'type' => 'url' ),
				),
				'location' => array(
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'pntpe_saude',
						),
					),
				),
			)
		);

		// Dimensão 19 — Educação e Assistência Social (19.1 a 19.4).
		acf_add_local_field_group(
			array(
				'key'      => 'group_pntpe_educacao',
				'title'    => 'Dados de Educação e Assistência Social (PNTP Dim. 19)',
				'fields'   => array(
					array(
						'key'     => 'field_pntpe_educacao_categoria',
						'label'   => 'Submódulo / Critério PNTP',
						'name'    => 'categoria_educacao',
						'type'    => 'select',
						'choices' => array(
							'plano-educacao'       => '19.1 Plano Municipal de Educação (PME) e Resultados',
							'creches'              => '19.2 Lista de Espera em Creches e Priorização',
							'conselho-fundeb'      => '19.3 Conselho do FUNDEB (CACS-FUNDEB)',
							'conselho-assistencia' => '19.4 Conselho Municipal de Assistência Social (CMAS)',
						),
					),
					array( 'key' => 'field_pntpe_educacao_exercicio', 'label' => 'Exercício (Ano)', 'name' => 'exercicio', 'type' => 'number' ),
					array( 'key' => 'field_pntpe_educacao_unidade', 'label' => 'Creche / Escola / Órgão / Segmento', 'name' => 'unidade_segmento', 'type' => 'text' ),
					array( 'key' => 'field_pntpe_educacao_identificacao', 'label' => 'Protocolo (LGPD) / Membro / Tipo de Documento', 'name' => 'identificacao_membro', 'type' => 'text' ),
					array( 'key' => 'field_pntpe_educacao_detalhe', 'label' => 'Faixa Etária / Critério de Priorização / Cargo', 'name' => 'detalhe_criterio', 'type' => 'text' ),
					array( 'key' => 'field_pntpe_educacao_posicao', 'label' => 'Posição na Fila / Mandato', 'name' => 'posicao_mandato', 'type' => 'text' ),
					array( 'key' => 'field_pntpe_educacao_situacao', 'label' => 'Situação', 'name' => 'situacao', 'type' => 'text' ),
					array( 'key' => 'field_pntpe_educacao_data', 'label' => 'Data de Inscrição / Publicação', 'name' => 'data_referencia', 'type' => 'date_picker', 'return_format' => 'Y-m-d' ),
					array( 'key' => 'field_pntpe_educacao_arquivo', 'label' => 'Documento / Ata / Relatório PDF', 'name' => 'arquivo_documento', 'type' => 'file', 'return_format' => 'array' ),
					array( 'key' => 'field_pntpe_educacao_link', 'label' => 'Link Externo', 'name' => 'link_documento', 'type' => 'url' ),
				),
				'location' => array(
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'pntpe_educacao',
						),
					),
				),
			)
		);
	}
}
