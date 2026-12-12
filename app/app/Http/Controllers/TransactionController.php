<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\Source;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $query = Transaction::with(['account', 'category', 'source', 'counterpartyAccount'])
            ->orderBy('date', 'desc')
            ->orderBy('position', 'asc')
            ->orderBy('id', 'desc');

        $period = $this->resolvePeriod($request);

        if ($request->filled('account_id')) {
            $query->where('account_id', $request->account_id);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        // Desde Reportes: «none» = movimientos sin categoría / sin fuente
        foreach (['category_id', 'source_id'] as $field) {
            if ($request->filled($field)) {
                $request->input($field) === 'none'
                    ? $query->whereNull($field)
                    : $query->where($field, (int) $request->input($field));
            }
        }
        if ($request->filled('search')) {
            $query->where('description', 'like', '%' . $request->search . '%');
        }

        [$from, $to] = $this->periodRange($period, $request);
        if ($from) $query->whereDate('date', '>=', $from);
        if ($to)   $query->whereDate('date', '<=', $to);

        // Cuántos filtros hay puestos (sin contar el periodo por omisión)
        $activeFilters = collect(['account_id', 'type', 'search', 'category_id', 'source_id'])
            ->filter(fn ($key) => $request->filled($key))->count()
            + ($period !== $this->defaultPeriod($request) ? 1 : 0);
        $hasFilter = $activeFilters > 0;

        $found    = $query->get();
        $grouped  = $found->groupBy(fn ($tx) => $tx->date->format('Y-m'));
        // Resumen de lo encontrado; las transferencias no son ingreso ni egreso
        $summary  = [
            'count'   => $found->count(),
            'income'  => bcsum($found->whereIn('type', [Transaction::TYPE_INCOME, Transaction::TYPE_INTEREST])->pluck('amount')),
            'expense' => bcsum($found->whereIn('type', [Transaction::TYPE_EXPENSE, Transaction::TYPE_FEE])->pluck('amount')),
        ];
        $accounts = Account::where('is_active', true)->orderBy('name')->get();

        $filterCategory = match (true) {
            ! $request->filled('category_id')         => null,
            $request->input('category_id') === 'none' => 'Sin categoría',
            default => \App\Models\Category::whereKey((int) $request->input('category_id'))->value('name'),
        };
        $filterSource = match (true) {
            ! $request->filled('source_id')         => null,
            $request->input('source_id') === 'none' => 'Sin fuente',
            default => \App\Models\Source::whereKey((int) $request->input('source_id'))->value('name'),
        };

        return view('pages.transactions.index', compact(
            'grouped', 'accounts', 'hasFilter', 'activeFilters', 'filterCategory', 'filterSource', 'period', 'summary'
        ));
    }

    public const PERIODS = ['90d', 'month', 'last_month', 'year', 'all', 'custom'];

    /**
     * Periodo que se muestra: el que eligió el usuario o, si no eligió, el que se deduce:
     * fechas sueltas (enlaces de Reportes y del Panel) = personalizado; una búsqueda o un
     * filtro de categoría/fuente recorre todo el historial; sin nada, los últimos 90 días.
     */
    private function resolvePeriod(Request $request): string
    {
        $asked = $request->input('period');

        return in_array($asked, self::PERIODS, true) ? $asked : $this->defaultPeriod($request);
    }

    private function defaultPeriod(Request $request): string
    {
        return match (true) {
            $request->filled('from') || $request->filled('to')                                  => 'custom',
            $request->filled('search') || $request->filled('category_id') || $request->filled('source_id') => 'all',
            default                                                                             => '90d',
        };
    }

    /** @return array{0: ?string, 1: ?string} desde y hasta (Y-m-d) del periodo */
    private function periodRange(string $period, Request $request): array
    {
        $today = now();

        return match ($period) {
            '90d'        => [$today->copy()->subDays(90)->toDateString(), null],
            'month'      => [$today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString()],
            'last_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $today->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            'year'       => [$today->copy()->startOfYear()->toDateString(), null],
            'custom'     => [$request->filled('from') ? $request->from : null, $request->filled('to') ? $request->to : null],
            default      => [null, null],
        };
    }

    public function create(Request $request): View
    {
        $accounts = Account::where('is_active', true)->get()
            ->sortBy(fn (Account $a) => mb_strtolower($a->institutionLabel() . '·' . $a->name))
            ->values();
        $categories = Category::active()->with('children')->orderBy('kind')->orderBy('name')->get();
        $sources    = Source::active()->orderBy('name')->get();

        return view('pages.transactions.form', [
            'transaction' => new Transaction(['date' => now()->format('Y-m-d'), 'type' => $request->type ?? 'expense']),
            'accounts'    => $accounts,
            'categories'  => $categories,
            'sources'     => $sources,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeMoney($request, ['amount']);

        $data = $request->validate([
            'date'                    => 'required|date',
            'type'                    => 'required|in:income,expense,transfer,interest,fee',
            'amount'                  => 'required|numeric|min:0.01',
            'account_id'              => 'required|exists:accounts,id',
            'category_id'             => 'nullable|exists:categories,id',
            'source_id'               => 'nullable|exists:sources,id',
            'counterparty_account_id' => 'required_if:type,transfer|nullable|exists:accounts,id|different:account_id',
            'description'             => 'nullable|string|max:500',
        ]);

        Transaction::create($data);

        $back = $this->safeRedirectTo($request->input('redirect_to'));

        if ($request->has('save_and_new')) {
            // Desde una cuenta: vuelve ahí con el modal listo para el siguiente
            $target = $back
                ? $back . (str_contains($back, '?') ? '&' : '?') . 'new=1'
                : route('transactions.create');

            return redirect($target)->with('status', 'Movimiento guardado.');
        }

        return redirect($back ?: route('transactions.index'))->with('status', 'Movimiento guardado.');
    }

    public function edit(Transaction $transaction): View
    {
        $accounts = Account::where('is_active', true)->get()
            ->sortBy(fn (Account $a) => mb_strtolower($a->institutionLabel() . '·' . $a->name))
            ->values();
        $categories = Category::active()->with('children')->orderBy('kind')->orderBy('name')->get();
        $sources    = Source::active()->orderBy('name')->get();

        return view('pages.transactions.form', compact('transaction', 'accounts', 'categories', 'sources'));
    }

    /**
     * Formulario de edición sin layout, para inyectarlo en el modal que se
     * abre desde la vista de cuenta (no saca a Hans de /accounts/{id}).
     */
    public function editModal(Request $request, Transaction $transaction): View
    {
        return $this->modalForm($request, $transaction);
    }

    /** Igual que editModal pero para un movimiento nuevo */
    public function createModal(Request $request): View
    {
        return $this->modalForm($request, new Transaction([
            'date'        => $request->query('date', now()->format('Y-m-d')),
            'type'        => $request->query('type', 'expense'),
            'account_id'  => $request->query('account_id'),
            'description' => $request->query('description'),
        ]));
    }

    private function modalForm(Request $request, Transaction $transaction): View
    {
        $accounts = Account::where('is_active', true)->get()
            ->sortBy(fn (Account $a) => mb_strtolower($a->institutionLabel() . '·' . $a->name))
            ->values();

        return view('pages.transactions.modal-form', [
            'transaction' => $transaction,
            'recurrings'  => $transaction->exists && ! $transaction->recurring_charge_id
                ? \App\Models\RecurringCharge::active()->where('account_id', $transaction->account_id)
                    ->where('type', $transaction->type)->orderBy('next_application_date')->get()
                : collect(),
            'accounts'    => $accounts,
            'categories'  => Category::active()->with('children')->orderBy('kind')->orderBy('name')->get(),
            'sources'     => Source::active()->orderBy('name')->get(),
            'redirectTo'  => $this->safeRedirectTo($request->query('redirect_to')),
        ]);
    }

    public function update(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->normalizeMoney($request, ['amount']);

        $data = $request->validate([
            'date'                    => 'required|date',
            'type'                    => 'required|in:income,expense,transfer,interest,fee',
            'amount'                  => 'required|numeric|min:0.01',
            'account_id'              => 'required|exists:accounts,id',
            'category_id'             => 'nullable|exists:categories,id',
            'source_id'               => 'nullable|exists:sources,id',
            'counterparty_account_id' => 'required_if:type,transfer|nullable|exists:accounts,id|different:account_id',
            'description'             => 'nullable|string|max:500',
            'link_recurring_id'       => 'nullable|integer|exists:recurring_charges,id',
        ]);

        $transaction->update(\Illuminate\Support\Arr::except($data, 'link_recurring_id'));

        $status = 'Movimiento actualizado.';

        // Ligar a un cargo recurrente: cuenta como su aplicación pendiente, sin crear otro movimiento
        if (! empty($data['link_recurring_id'])) {
            $charge = \App\Models\RecurringCharge::find($data['link_recurring_id']);

            $status = $charge && app(\App\Services\RecurringChargeService::class)->linkTransaction($charge, $transaction->fresh())
                ? 'Movimiento ligado a «' . $charge->name . '».' . ($charge->fresh()->is_active
                    ? ' Próximo cargo: ' . $charge->fresh()->next_application_date->translatedFormat('j M Y') . '.'
                    : ' Con este quedó completo.')
                : 'Movimiento actualizado, pero no se pudo ligar: el cargo recurrente es de otra cuenta o tipo.';
        }

        $back = $this->safeRedirectTo($request->input('redirect_to'));

        return redirect($back ?: route('transactions.index'))->with('status', $status);
    }

    /** Deshace la liga con un cargo recurrente; el movimiento no se toca */
    public function unlinkRecurring(Request $request, Transaction $transaction): RedirectResponse
    {
        $charge = app(\App\Services\RecurringChargeService::class)->unlinkTransaction($transaction);
        $back   = $this->safeRedirectTo($request->input('redirect_to'));

        return redirect($back ?: route('transactions.index'))->with('status', $charge
            ? 'Se desligó de «' . $charge->name . '». El cargo vuelve a estar pendiente desde el '
                . $charge->next_application_date->translatedFormat('j M Y') . '.'
            : 'Ese movimiento no estaba ligado a ningún cargo recurrente.');
    }

    /**
     * Solo acepta rutas internas ("/accounts/2"), nunca URLs externas ni
     * protocol-relative, para no convertir el form en un open redirect.
     */
    private function safeRedirectTo(?string $target): ?string
    {
        if (! is_string($target) || $target === '') {
            return null;
        }

        return preg_match('#^/(?!/)[\w\-/?=&%.]*$#', $target) === 1 ? $target : null;
    }

    /**
     * Reordena manualmente los movimientos de un mismo día (conciliación
     * visual contra el estado de cuenta). Solo acepta ids de la misma fecha.
     */
    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer|exists:transactions,id',
        ]);

        $transactions = Transaction::whereIn('id', $data['ids'])->get();

        if ($transactions->count() !== count($data['ids'])) {
            return response()->json(['message' => 'Movimientos no encontrados.'], 422);
        }

        if ($transactions->pluck('date')->map(fn ($d) => $d->toDateString())->unique()->count() > 1) {
            return response()->json(['message' => 'Solo se puede reordenar dentro del mismo día.'], 422);
        }

        $byId = $transactions->keyBy('id');

        foreach ($data['ids'] as $index => $id) {
            // 1-based: el 0 queda reservado para «sin acomodar»
            $byId[$id]->update(['position' => $index + 1]);
        }

        return response()->json(['ok' => true]);
    }

    public function duplicate(Request $request, Transaction $transaction): RedirectResponse
    {
        // Copia el movimiento con la fecha de hoy y redirige al form de edición
        $copy = $transaction->replicate(['created_at', 'updated_at']);
        $copy->date = now()->toDateString();
        $copy->save();

        $back = $this->safeRedirectTo($request->input('redirect_to'));

        // Desde una cuenta: vuelve ahí con el modal abierto sobre la copia
        $target = $back
            ? $back . (str_contains($back, '?') ? '&' : '?') . 'edit=' . $copy->id
            : route('transactions.edit', $copy);

        return redirect($target)->with('status', 'Movimiento duplicado. Ajusta los datos y guarda.');
    }

    public function destroy(Request $request, Transaction $transaction): RedirectResponse
    {
        $transaction->delete();

        $back = $this->safeRedirectTo($request->input('redirect_to'));

        return redirect($back ?: route('transactions.index'))->with('status', 'Movimiento eliminado.');
    }
}
