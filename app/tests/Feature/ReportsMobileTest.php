<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;
use Tests\Traits\WithTotpSession;

class ReportsMobileTest extends TestCase
{
    use RefreshDatabase, WithTotpSession;

    private Account $account;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-11 10:00:00');

        $this->account = Account::create([
            'name' => 'Cheques', 'type' => 'debit', 'institution' => 'banamex', 'initial_balance' => '0.00', 'color' => '#373737',
        ]);

        $this->actingAsVerified(User::factory()->create());
    }

    private function expense(string $date, string $amount, ?Category $category = null): void
    {
        Transaction::create([
            'date' => $date, 'type' => 'expense', 'amount' => $amount, 'description' => 'Gasto',
            'account_id' => $this->account->id, 'category_id' => $category?->id,
        ]);
    }

    public function test_el_reporte_anual_navega_por_años_y_no_pasa_del_actual(): void
    {
        $html = $this->get(route('reports.index'))->assertOk()->getContent();

        $this->assertStringContainsString('year=2025', $html);          // año anterior
        $this->assertStringNotContainsString('year=2027', $html);       // no hay «siguiente» en el año actual
        $this->assertStringContainsString('aria-label="Año anterior"', $html);

        $this->get(route('reports.index', ['year' => 2025]))->assertOk()
            ->assertSee('year=2026', false)
            ->assertSee('aria-label="Año siguiente"', false);
    }

    public function test_los_reportes_por_mes_navegan_por_meses_y_conservan_la_cuenta(): void
    {
        $html = $this->get(route('reports.index', ['type' => 'categories', 'month' => '2026-12', 'account_id' => $this->account->id]))
            ->assertOk()->getContent();

        $this->assertStringContainsString('Diciembre 2026', $html);
        $this->assertStringContainsString('month=2026-11', $html);      // mes anterior
        $this->assertStringContainsString('account_id=' . $this->account->id, $html);
        $this->assertStringNotContainsString('month=2027-01', $html);   // no se pasa del mes actual

        $this->get(route('reports.index', ['type' => 'sources', 'month' => '2026-10']))->assertOk()
            ->assertSee('Octubre 2026')
            ->assertSee('month=2026-11', false);
    }

    public function test_el_anual_oculta_en_movil_los_meses_vacios_y_enlaza_los_que_tienen_datos(): void
    {
        $this->expense('2026-11-03', '100.00');

        $html = $this->get(route('reports.index'))->assertOk()->getContent();

        $this->assertStringContainsString('type=categories&amp;month=2026-11', $html);
        $this->assertStringNotContainsString('month=2026-10', $html);   // octubre no tiene datos: sin enlace
        $this->assertSame(11, substr_count($html, 'hidden sm:table-row'));   // 11 meses vacíos
    }

    public function test_categorias_muestra_ocho_y_ofrece_ver_las_restantes_en_movil(): void
    {
        foreach (range(1, 10) as $n) {
            $this->expense('2026-12-05', (string) (100 + $n) . '.00', Category::create(['name' => "Categoría {$n}", 'kind' => 'expense']));
        }

        $html = $this->get(route('reports.index', ['type' => 'categories', 'month' => '2026-12']))->assertOk()->getContent();

        $this->assertStringContainsString('Ver las 2 restantes', $html);
        $this->assertSame(2, substr_count($html, 'x-show="all" x-cloak'));
    }

    public function test_con_ocho_categorias_o_menos_no_hay_boton_de_ver_mas(): void
    {
        $this->expense('2026-12-05', '100.00', Category::create(['name' => 'Súper', 'kind' => 'expense']));

        $this->get(route('reports.index', ['type' => 'categories', 'month' => '2026-12']))->assertOk()
            ->assertDontSee('restantes');
    }
}
