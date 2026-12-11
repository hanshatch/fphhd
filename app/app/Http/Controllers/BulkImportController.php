<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringCharge;
use App\Services\AccountService;
use App\Services\BulkStatementImportService;
use App\Services\StatementImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Importar capturas de todas las cuentas a la vez: se suben juntas, cada una
 * se lee y se asigna a su cuenta, y se confirma todo en una sola pantalla.
 */
class BulkImportController extends Controller
{
    public function __construct(
        private BulkStatementImportService $bulk,
        private StatementImportService $import,
    ) {}

    public function create(): View
    {
        return view('pages.import.create', [
            'configured' => $this->bulk->isConfigured(),
            'max'        => BulkStatementImportService::MAX_IMAGES,
        ]);
    }

    /** Abre el lote; el navegador manda luego cada captura por separado */
    public function start(Request $request): JsonResponse
    {
        $data = $request->validate(['count' => 'required|integer|min:1|max:' . BulkStatementImportService::MAX_IMAGES]);

        return response()->json(['batch' => $this->bulk->start($data['count'])]);
    }

    public function scan(Request $request, string $batch): JsonResponse
    {
        abort_unless($this->bulk->exists($batch), 404);

        $data = $request->validate([
            'index' => 'required|integer|min:0|max:' . (BulkStatementImportService::MAX_IMAGES - 1),
            'image' => 'required|image|max:10240',
        ]);

        return response()->json($this->bulk->scan($batch, (int) $data['index'], $request->file('image')));
    }

    public function review(string $batch): View|RedirectResponse
    {
        $built = $this->bulk->build($batch);

        if ($built === null) {
            return redirect()->route('import.create')->with('status', 'La importación expiró. Sube las capturas de nuevo.');
        }

        $accounts = Account::whereIn('id', array_keys($built['accounts']))->get()->keyBy('id');

        $sections = collect($built['accounts'])->map(fn (string $token, int $id) => [
            'account'    => $accounts[$id],
            'rows'       => $this->import->draft($accounts[$id], $token) ?? [],
            'gaps'       => $this->import->gapWarnings($accounts[$id], $token),
            'images'     => collect($built['images'])->where('account_id', $id),
            'recurrings' => RecurringCharge::active()->where('account_id', $id)->orderBy('next_application_date')->get(),
        ])->sortBy(fn ($s) => mb_strtolower($s['account']->displayLabel()));

        $all = $this->bulk->accounts();

        return view('pages.import.review', [
            'batch'      => $batch,
            'sections'   => $sections,
            'pairs'      => $built['pairs'],
            'unassigned' => collect($built['images'])->filter(fn ($img) => $img['ok'] && ! $img['account_id']),
            'failed'     => collect($built['images'])->reject(fn ($img) => $img['ok']),
            'choices'    => $all->sortBy(fn (Account $a) => mb_strtolower($a->displayLabel()))->values(),
            'categories' => Category::active()->with('children')->orderBy('kind')->orderBy('name')->get(),
            'everyone'   => Account::where('is_active', true)->get()->sortBy(fn (Account $a) => mb_strtolower($a->displayLabel()))->values(),
        ]);
    }

    /** Asigna o corrige la cuenta de una captura y rearma la revisión */
    public function assign(Request $request, string $batch): RedirectResponse
    {
        $data = $request->validate([
            'index'      => 'required|integer|min:0',
            'account_id' => 'required|integer|exists:accounts,id',
        ]);

        $this->bulk->assign($batch, (int) $data['index'], Account::findOrFail($data['account_id']));

        return redirect()->route('import.review', $batch);
    }

    public function store(Request $request, string $batch): RedirectResponse
    {
        $built = $this->bulk->build($batch);

        if ($built === null) {
            return redirect()->route('import.create')->with('status', 'La importación expiró. Sube las capturas de nuevo.');
        }

        $p    = 'accounts.*.rows.*.';
        $data = $request->validate([
            'accounts'                       => 'required|array',
            'accounts.*.rows'                => 'array',
            $p . 'include'                   => 'nullable|boolean',
            $p . 'date'                      => 'nullable|date',
            $p . 'description'               => 'required|string|max:500',
            $p . 'amount'                    => 'required|string',
            $p . 'type'                      => 'required|in:expense,income,interest,transfer_out,transfer_in',
            $p . 'category_id'               => 'nullable|exists:categories,id',
            $p . 'source_id'                 => 'nullable|exists:sources,id',
            $p . 'counterparty_account_id'   => 'nullable|integer|exists:accounts,id',
            $p . 'twin_id'                   => 'nullable|integer',
            $p . 'recurring_id'              => 'nullable|integer',
            $p . 'adjust_tx_id'              => 'nullable|integer',
            'balances'                       => 'nullable|array',
            'balances.*'                     => 'nullable|string|max:20',
        ]);

        $input = [];

        foreach ($data['accounts'] as $id => $section) {
            if (! isset($built['accounts'][$id])) {
                continue;
            }

            foreach ($section['rows'] ?? [] as $i => $row) {
                if (! empty($row['include']) && empty($row['date'])) {
                    throw ValidationException::withMessages([
                        "accounts.{$id}.rows.{$i}.date" => '«' . $row['description'] . '»: escribe la fecha del movimiento o desmárcalo.',
                    ]);
                }

                if (! empty($row['include'])
                    && in_array($row['type'], StatementImportService::TYPES_TRANSFER, true)
                    && (int) ($row['counterparty_account_id'] ?? 0) === (int) $id) {
                    throw ValidationException::withMessages([
                        "accounts.{$id}.rows.{$i}.counterparty_account_id" => '«' . $row['description'] . '»: elige la otra cuenta de la transferencia.',
                    ]);
                }
            }

            $input[$id] = $section['rows'] ?? [];
        }

        $r = $this->bulk->store($batch, $input);

        $parts = array_filter([
            $r['created'] === 1 ? 'Se registró 1 movimiento.' : ($r['created'] > 1 ? "Se registraron {$r['created']} movimientos." : null),
            $r['applied'] ? "{$r['applied']} cargos recurrentes aplicados." : null,
            $r['adjusted'] ? "{$r['adjusted']} cargos recurrentes ajustados al monto real." : null,
            $r['linked'] ? "{$r['linked']} movimientos que ya existían quedaron como transferencias." : null,
            $r['reconciled'] ? "{$r['reconciled']} transferencias se conciliaron solas." : null,
            $r['pending'] ? "{$r['pending']} transferencias quedaron por conciliar." : null,
        ]);

        // Cuadre opcional de cada cuenta contra el saldo que dice el banco
        foreach ($data['balances'] ?? [] as $id => $target) {
            $account = isset($built['accounts'][$id]) ? Account::find($id) : null;

            if ($account === null || blank($target) || parse_money($target) === null) {
                continue;
            }

            $s    = app(AccountService::class)->squareWithBank($account, $target);
            $name = '«' . $account->displayLabel() . '»';

            $parts[] = match (true) {
                bccomp($s['diff'], '0', 2) === 0 => "{$name} cuadra con el banco.",
                $s['interest'] !== null          => "{$name}: registré " . format_currency($s['diff']) . ' de rendimientos para cuadrar.',
                default                          => "⚠️ {$name} NO cuadra: al banco le " . (bccomp($s['diff'], '0', 2) > 0 ? 'sobran ' : 'faltan ')
                    . format_currency(ltrim($s['diff'], '-')) . ' contra FP.',
            };
        }

        return redirect()->route('accounts.index')
            ->with('status', $parts === [] ? 'No se registró ningún movimiento.' : implode(' ', $parts));
    }
}
