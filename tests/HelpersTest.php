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
}
