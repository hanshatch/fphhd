<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CreditCard;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\WithTotpSession;

class AccountsListMobileTest extends TestCase
{
    use RefreshDatabase, WithTotpSession;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsVerified(User::factory()->create());
    }

    private function account(string $name, string $type, string $initial, bool $active = true, string $institution = 'banamex'): Account
    {
        return Account::create([
            'name' => $name, 'type' => $type, 'institution' => $institution,
            'initial_balance' => $initial, 'color' => '#373737', 'is_active' => $active,
        ]);
    }

    public function test_el_patrimonio_se_desglosa_en_lo_que_tienes_y_lo_que_debes(): void
    {
        $this->account('Cheques', 'debit', '10000.00');
        $this->account('Ahorro', 'savings', '5000.00', institution: 'nu');
        $this->account('Tarjeta', 'credit', '3000.00');
        // Una cuenta inactiva no cuenta para el patrimonio
        $this->account('Vieja', 'debit', '999.00', active: false);

        $html = $this->get(route('accounts.index'))->assertOk()->getContent();

        $this->assertStringContainsString('Lo que tienes', $html);
        $this->assertStringContainsString('$15,000.00', $html);   // 10,000 + 5,000
        $this->assertStringContainsString('Lo que debes', $html);
        $this->assertStringContainsString('$12,000.00', $html);   // patrimonio: 15,000 − 3,000
    }

    public function test_un_debito_en_numeros_rojos_conserva_su_signo(): void
    {
        $cuenta = $this->account('Cheques', 'debit', '100.00');
        Transaction::create(['date' => now()->toDateString(), 'type' => 'expense', 'amount' => '350.00', 'account_id' => $cuenta->id, 'description' => 'Compra']);

        $this->get(route('accounts.index'))->assertOk()->assertSee('−$250.00', false);
    }

    public function test_las_inactivas_van_al_final_de_su_grupo_y_atenuadas(): void
    {
        $this->account('A inactiva', 'debit', '0.00', active: false);
        $this->account('Z activa', 'debit', '0.00');

        $html = $this->get(route('accounts.index'))->assertOk()->getContent();

        $this->assertLessThan(strpos($html, 'A inactiva'), strpos($html, 'Z activa'));
        $this->assertStringContainsString('opacity-60', $html);
        $this->assertStringContainsString('Inactiva', $html);
    }

    public function test_la_tarjeta_muestra_cuanto_del_limite_lleva_usado_y_su_dia_de_pago(): void
    {
        $tarjeta = $this->account('Tarjeta', 'credit', '15000.00');
        CreditCard::create(['account_id' => $tarjeta->id, 'statement_day' => 15, 'payment_day' => 5, 'credit_limit' => '60000.00']);

        $html = $this->get(route('accounts.index'))->assertOk()->getContent();

        $this->assertStringContainsString('25% de $60,000', $html);
        $this->assertStringContainsString('paga el 5', $html);
    }

    public function test_el_mas_de_cada_grupo_abre_el_formulario_con_ese_tipo(): void
    {
        $this->account('Tarjeta', 'credit', '0.00');

        $this->get(route('accounts.index'))->assertOk()
            ->assertSee(route('accounts.create', ['type' => 'credit']), false)
            ->assertSee('Nueva cuenta en Tarjetas de crédito', false);

        $this->get(route('accounts.create', ['type' => 'credit']))->assertOk()
            ->assertSee("type: 'credit'", false);

        // Un tipo inventado se ignora
        $this->get(route('accounts.create', ['type' => 'zzz']))->assertOk()->assertSee("type: 'debit'", false);
    }
}
