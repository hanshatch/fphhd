<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;
use Tests\Traits\WithTotpSession;

class AccountShowMobileTest extends TestCase
{
    use RefreshDatabase, WithTotpSession;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-11 10:00:00');
        $this->actingAsVerified(User::factory()->create());
    }

    private function account(string $type = 'debit', string $initial = '0.00'): Account
    {
        return Account::create([
            'name' => 'Cuenta de prueba', 'type' => $type, 'institution' => 'banamex',
            'initial_balance' => $initial, 'color' => '#373737', 'bank_last4' => '4821',
        ]);
    }

    private function expense(Account $account, string $date, string $amount = '10.00'): void
    {
        Transaction::create(['date' => $date, 'type' => 'expense', 'amount' => $amount, 'description' => 'Gasto', 'account_id' => $account->id]);
    }

    public function test_solo_el_mes_mas_reciente_empieza_abierto_y_cada_mes_se_puede_plegar(): void
    {
        $account = $this->account();
        $this->expense($account, '2026-12-03');
        $this->expense($account, '2026-11-03');

        $html = $this->get(route('accounts.show', $account))->assertOk()->getContent();

        $this->assertStringContainsString("monthGroup('{$account->id}-2026-12', true)", $html);
        $this->assertStringContainsString("monthGroup('{$account->id}-2026-11', false)", $html);
        $this->assertStringContainsString('function monthGroup', $html);
        // El encabezado del mes es un botón con el resumen a la vista
        $this->assertStringContainsString('1 movimiento', $html);
    }

    public function test_una_tarjeta_con_saldo_negativo_dice_saldo_a_favor(): void
    {
        $card = $this->account('credit', '0.00');
        Transaction::create(['date' => '2026-12-03', 'type' => 'income', 'amount' => '500.00', 'description' => 'Pago de más', 'account_id' => $card->id]);

        $this->get(route('accounts.show', $card))->assertOk()->assertSee('Saldo a favor');

        $this->get(route('accounts.show', $this->account('credit', '300.00')))->assertOk()->assertSee('Saldo deudor');
    }

    public function test_el_encabezado_no_repite_el_nombre_y_trae_la_terminacion(): void
    {
        $account = $this->account();

        $html = $this->get(route('accounts.show', $account))->assertOk()->getContent();

        $this->assertStringContainsString('Cuenta bancaria', $html);
        $this->assertStringContainsString('••4821', $html);
        $this->assertSame(1, substr_count($html, '>Cuenta de prueba<'));   // solo en el título de la página
    }

    public function test_la_franja_de_la_agarradera_solo_se_reserva_en_meses_con_dias_reordenables(): void
    {
        $account = $this->account();
        // Diciembre: un movimiento por día → sin franja. Noviembre: dos el mismo día → con franja.
        $this->expense($account, '2026-12-03');
        $this->expense($account, '2026-12-04');
        $this->expense($account, '2026-11-03');
        $this->expense($account, '2026-11-03');

        $html = $this->get(route('accounts.show', $account))->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'data-drag-handle data-no-spinner'));
        $this->assertSame(0, substr_count($html, 'data-grip-spacer'));
    }
}
