<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AccountService;
use App\Services\BulkStatementImportService;
use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Tests\Traits\WithTotpSession;

class BulkImportTest extends TestCase
{
    use RefreshDatabase, WithTotpSession;

    private Account $banamex;

    private Account $revolut;

    protected function setUp(): void
    {
        parent::setUp();

        $this->banamex = Account::create(['name' => 'Cheques', 'type' => 'debit', 'institution' => 'banamex', 'initial_balance' => '10000.00', 'color' => '#373737']);
        $this->revolut = Account::create(['name' => 'Ahorro', 'type' => 'savings', 'institution' => 'revolut', 'initial_balance' => '0.00', 'color' => '#373737']);
    }

    /** Cada respuesta del lector: banco reconocido, cuenta elegida de la lista y movimientos */
    private function fakeScreens(array ...$screens): void
    {
        config(['services.openai.api_key' => 'test-oa-key']);
        Http::preventStrayRequests();

        $sequence = Http::fakeSequence('api.openai.com/*');

        foreach ($screens as $screen) {
            $sequence->pushResponse(Http::response(['choices' => [['message' => ['content' => json_encode($screen)]]]]));
        }
    }

    private function label(Account $account): string
    {
        return app(BulkStatementImportService::class)->label($account);
    }

    /** Sube las capturas como lo hace el navegador: abre el lote y manda una por una */
    private function scanAll(int $count): string
    {
        $this->actingAsVerified(User::factory()->create());

        $batch = $this->postJson(route('import.start'), ['count' => $count])->assertOk()->json('batch');

        for ($i = 0; $i < $count; $i++) {
            $this->post(route('import.scan', $batch), [
                'index' => $i,
                'image' => UploadedFile::fake()->image("captura{$i}.png", 800, 1200),
            ])->assertOk()->assertJson(['ok' => true]);
        }

        return $batch;
    }

    public function test_screens_of_several_accounts_are_reviewed_together_and_own_transfers_are_joined(): void
    {
        $this->fakeScreens(
            ['app' => 'banamex', 'account' => $this->label($this->banamex), 'title' => 'Cheques', 'charges' => [
                ['amount' => '5000.00', 'description' => 'Transferencia SPEI a Revolut', 'date' => '2026-12-01', 'type' => 'expense', 'category' => null],
                ['amount' => '320.50', 'description' => 'Oxxo Satélite', 'date' => '2026-12-02', 'type' => 'expense', 'category' => null],
            ]],
            ['app' => 'revolut', 'account' => $this->label($this->revolut), 'title' => 'Ahorro', 'charges' => [
                ['amount' => '5000.00', 'description' => 'Depósito de Hans Hatch', 'date' => '2026-12-02', 'type' => 'income', 'category' => null],
            ]],
        );

        $batch = $this->scanAll(2);
        $bulk  = app(BulkStatementImportService::class);
        $built = $bulk->build($batch);

        $this->assertSame(1, $built['pairs']);
        $this->assertEqualsCanonicalizing([$this->banamex->id, $this->revolut->id], array_keys($built['accounts']));

        $this->get(route('import.review', $batch))->assertOk()
            ->assertSee('Oxxo Satélite')
            ->assertSee('Se registra una sola transferencia')
            ->assertSee('Es la llegada de la transferencia');

        $import = app(\App\Services\StatementImportService::class);
        $post   = function (Account $account) use ($import, $built) {
            return array_map(fn ($r) => [
                'include'                 => empty($r['paired']) && ! $r['duplicate'] ? 1 : 0,
                'date'                    => $r['date'],
                'description'             => $r['description'],
                'amount'                  => $r['amount'],
                'type'                    => $r['type'],
                'counterparty_account_id' => $r['counterparty_account_id'],
            ], $import->draft($account, $built['accounts'][$account->id]));
        };

        $banamexRows = $import->draft($this->banamex, $built['accounts'][$this->banamex->id]);
        $this->assertSame('transfer_out', $banamexRows[0]['type']);
        $this->assertSame($this->revolut->id, $banamexRows[0]['counterparty_account_id']);

        $this->post(route('import.store', $batch), ['accounts' => [
            $this->banamex->id => ['rows' => $post($this->banamex)],
            $this->revolut->id => ['rows' => $post($this->revolut)],
        ]])->assertRedirect(route('accounts.index'));

        // Una sola transferencia (no un gasto más un ingreso) y el gasto normal
        $this->assertSame(2, Transaction::count());
        $this->assertSame(1, Transaction::where('type', Transaction::TYPE_TRANSFER)->count());

        $balances = app(AccountService::class);
        $this->assertSame('4679.50', $balances->balance($this->banamex));
        $this->assertSame('5000.00', $balances->balance($this->revolut));
        $this->assertFalse($bulk->exists($batch));
    }

    public function test_unrecognized_screen_waits_for_an_account_and_can_be_assigned(): void
    {
        $this->fakeScreens(
            ['app' => null, 'account' => null, 'title' => null, 'charges' => [
                ['amount' => '99.00', 'description' => 'Spotify', 'date' => '2026-12-03', 'type' => 'expense', 'category' => null],
            ]],
        );

        $batch = $this->scanAll(1);

        $this->get(route('import.review', $batch))->assertOk()->assertSee('¿De qué cuenta es esta captura?');

        $this->post(route('import.assign', $batch), ['index' => 0, 'account_id' => $this->revolut->id])
            ->assertRedirect(route('import.review', $batch));

        $this->get(route('import.review', $batch))->assertOk()->assertSee('Spotify')->assertDontSee('¿De qué cuenta es esta captura?');
    }

    public function test_wrong_bank_from_the_reader_falls_back_to_the_recognized_app(): void
    {
        // El lector dice «Banamex» en la lista pero reconoce la app de Revolut: manda la app
        $this->fakeScreens(
            ['app' => 'revolut', 'account' => $this->label($this->banamex), 'title' => 'Ahorro', 'charges' => [
                ['amount' => '12.34', 'description' => 'Intereses', 'date' => '2026-12-03', 'type' => 'income', 'category' => null],
            ]],
        );

        $batch = $this->scanAll(1);
        $built = app(BulkStatementImportService::class)->build($batch);

        $this->assertSame([$this->revolut->id], array_keys($built['accounts']));
    }
}
