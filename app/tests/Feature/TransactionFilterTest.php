<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;
use Tests\Traits\WithTotpSession;

class TransactionFilterTest extends TestCase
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

    private function tx(string $date, string $type, string $amount, string $description, ?Account $account = null): Transaction
    {
        return Transaction::create([
            'date' => $date, 'type' => $type, 'amount' => $amount, 'description' => $description,
            'account_id' => ($account ?? $this->account)->id,
        ]);
    }

    private function datos(): void
    {
        $this->tx('2026-12-05', 'expense', '100.00', 'Café de diciembre');
        $this->tx('2026-11-20', 'expense', '250.00', 'Súper de noviembre');
        $this->tx('2026-12-01', 'income', '5000.00', 'Nómina de diciembre');
        $this->tx('2026-03-10', 'expense', '999.00', 'Compra vieja de marzo');
    }

    public function test_sin_filtros_muestra_los_ultimos_90_dias_y_ofrece_ver_todo(): void
    {
        $this->datos();

        $this->get(route('transactions.index'))->assertOk()
            ->assertSee('Café de diciembre')
            ->assertSee('Súper de noviembre')
            ->assertDontSee('Compra vieja de marzo')
            ->assertSee('Ver todo el historial');
    }

    public function test_un_filtro_de_tipo_conserva_el_tope_de_90_dias(): void
    {
        $this->datos();

        $this->get(route('transactions.index', ['type' => 'expense', 'period' => '90d']))->assertOk()
            ->assertSee('Café de diciembre')
            ->assertDontSee('Nómina de diciembre')
            ->assertDontSee('Compra vieja de marzo');
    }

    public function test_este_mes_y_mes_pasado(): void
    {
        $this->datos();

        $this->get(route('transactions.index', ['period' => 'month']))->assertOk()
            ->assertSee('Café de diciembre')
            ->assertDontSee('Súper de noviembre');

        $this->get(route('transactions.index', ['period' => 'last_month']))->assertOk()
            ->assertSee('Súper de noviembre')
            ->assertDontSee('Café de diciembre');
    }

    public function test_todo_el_historial_y_la_busqueda_recorren_todo(): void
    {
        $this->datos();

        $this->get(route('transactions.index', ['period' => 'all']))->assertOk()->assertSee('Compra vieja de marzo');

        // Buscar sin elegir periodo no se limita a 90 días
        $this->get(route('transactions.index', ['search' => 'marzo']))->assertOk()
            ->assertSee('Compra vieja de marzo')
            ->assertDontSee('Ver todo el historial');
    }

    public function test_fechas_sueltas_de_reportes_y_panel_siguen_funcionando(): void
    {
        $this->datos();

        $this->get(route('transactions.index', ['from' => '2026-03-01', 'to' => '2026-03-31']))->assertOk()
            ->assertSee('Compra vieja de marzo')
            ->assertDontSee('Café de diciembre');

        // Un periodo elegido manda sobre fechas que se hayan quedado en la URL
        $this->get(route('transactions.index', ['period' => 'month', 'from' => '2026-03-01', 'to' => '2026-03-31']))->assertOk()
            ->assertSee('Café de diciembre')
            ->assertDontSee('Compra vieja de marzo');
    }

    public function test_el_resumen_cuenta_ingresos_y_egresos_sin_transferencias(): void
    {
        $this->datos();
        $other = Account::create(['name' => 'Ahorro', 'type' => 'savings', 'institution' => 'nu', 'initial_balance' => '0.00', 'color' => '#820ad1']);
        Transaction::create([
            'date' => '2026-12-06', 'type' => 'transfer', 'amount' => '700.00', 'description' => 'Traspaso',
            'account_id' => $this->account->id, 'counterparty_account_id' => $other->id,
        ]);

        $html = $this->get(route('transactions.index'))->assertOk()->getContent();

        $this->assertStringContainsString('4 movimientos', $html);
        $this->assertStringContainsString('+$5,000.00', $html);
        $this->assertStringContainsString('−$350.00', $html);   // 100 + 250, sin los 700 de la transferencia
    }

    public function test_los_chips_de_tipo_marcan_el_activo_y_limpiar_aparece_con_filtros(): void
    {
        $this->datos();

        $html = $this->get(route('transactions.index', ['type' => 'income']))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/name="type" value="income"[^>]*aria-pressed="true"/', $html);
        $this->assertMatchesRegularExpression('/name="type" value="expense"[^>]*aria-pressed="false"/', $html);
        $this->assertStringContainsString('Limpiar', $html);

        $this->get(route('transactions.index'))->assertOk()->assertDontSee('Limpiar');
    }

    public function test_sin_coincidencias_no_invita_a_registrar_el_primer_movimiento(): void
    {
        $this->datos();

        $this->get(route('transactions.index', ['search' => 'zzz-no-existe']))->assertOk()
            ->assertSee('Nada coincide con estos filtros')
            ->assertDontSee('Registra tu primer ingreso');
    }

    public function test_el_filtro_de_cuenta_se_combina_con_el_resto(): void
    {
        $this->datos();
        $other = Account::create(['name' => 'Ahorro', 'type' => 'savings', 'institution' => 'nu', 'initial_balance' => '0.00', 'color' => '#820ad1']);
        $this->tx('2026-12-07', 'expense', '80.00', 'Gasto del ahorro', $other);

        $this->get(route('transactions.index', ['account_id' => $other->id]))->assertOk()
            ->assertSee('Gasto del ahorro')
            ->assertDontSee('Café de diciembre');
    }
}
