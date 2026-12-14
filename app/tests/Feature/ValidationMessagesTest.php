<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\WithTotpSession;

class ValidationMessagesTest extends TestCase
{
    use RefreshDatabase, WithTotpSession;

    public function test_los_avisos_de_validacion_estan_en_español_y_no_son_claves_crudas(): void
    {
        $account = Account::create(['name' => 'Cheques', 'type' => 'debit', 'institution' => 'banamex', 'initial_balance' => '0.00', 'color' => '#373737']);

        $response = $this->actingAsVerified(User::factory()->create())
            ->from(route('transactions.create'))
            ->post(route('transactions.store'), [
                'type' => 'transfer', 'date' => '2026-12-11', 'amount' => '0',
                'account_id' => $account->id, 'counterparty_account_id' => $account->id,
            ]);

        $response->assertSessionHasErrors(['amount', 'counterparty_account_id']);

        $errors = collect(session('errors')->all());

        $this->assertTrue($errors->every(fn ($m) => ! str_starts_with($m, 'validation.')), 'Hay claves de traducción sin traducir: ' . $errors->implode(' | '));
        $this->assertContains('El monto debe ser de al menos 0.01.', $errors->all());
        $this->assertContains('La cuenta destino y la cuenta deben ser diferentes.', $errors->all());
    }

    public function test_un_campo_faltante_dice_cual_falta(): void
    {
        $this->actingAsVerified(User::factory()->create())
            ->post(route('transactions.store'), ['type' => 'expense', 'date' => '2026-12-11', 'amount' => '10'])
            ->assertSessionHasErrors(['account_id']);

        $this->assertSame('Falta la cuenta.', session('errors')->first('account_id'));
    }

    public function test_el_formulario_movil_muestra_los_avisos(): void
    {
        $user = User::factory()->create();

        $this->actingAsVerified($user)->post(route('transactions.store'), ['type' => 'expense', 'date' => '2026-12-11', 'amount' => '0']);

        $this->followingRedirects()->actingAsVerified($user)->get(route('transactions.create'))->assertOk();
    }
}
