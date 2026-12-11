<?php

namespace App\Services;

use App\Models\Account;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Importa de una vez las capturas de varias cuentas: cada imagen se lee por
 * separado (el navegador las manda una por una para no topar con el tiempo
 * límite del servidor), se reconoce de qué cuenta es y al final se arma una
 * sola revisión. Un cargo en una cuenta y un abono del mismo monto en otra
 * cuenta propia, a pocos días, se unen en una sola transferencia.
 */
class BulkStatementImportService
{
    public const MAX_IMAGES = 40;

    private const TTL_MINUTES = 120;

    /** Días de diferencia aceptados entre la salida y la llegada de una transferencia */
    private const PAIR_DAYS = 3;

    private const TYPE_LABELS = [
        Account::TYPE_DEBIT      => 'débito',
        Account::TYPE_CREDIT     => 'tarjeta de crédito',
        Account::TYPE_SAVINGS    => 'ahorro',
        Account::TYPE_INVESTMENT => 'inversión',
    ];

    public function __construct(private StatementImportService $import) {}

    public function isConfigured(): bool
    {
        return $this->import->isConfigured();
    }

    /** Abre un lote para $count capturas; devuelve su token */
    public function start(int $count): string
    {
        $batch = Str::random(32);

        Cache::put($this->key($batch), ['count' => $count], now()->addMinutes(self::TTL_MINUTES));

        return $batch;
    }

    public function exists(string $batch): bool
    {
        return Cache::has($this->key($batch));
    }

    /** Cuentas a las que puede pertenecer una captura (el efectivo no tiene app) */
    public function accounts(): Collection
    {
        return Account::where('is_active', true)->where('type', '<>', Account::TYPE_CASH)->orderBy('id')->get();
    }

    /** Cómo se le presenta cada cuenta al lector: banco, nombre, tipo y terminación */
    public function label(Account $account): string
    {
        $parts = array_filter([
            self::TYPE_LABELS[$account->type] ?? null,
            $account->bank_last4 ? 'terminación ' . $account->bank_last4 : null,
        ]);

        return $account->displayLabel() . ($parts ? ' (' . implode(', ', $parts) . ')' : '');
    }

    /**
     * Lee una captura del lote y reconoce de qué cuenta es. Cada captura se guarda
     * aparte, así dos lecturas en paralelo no se pisan.
     *
     * @return array{ok: bool, account: ?string, count: int}
     */
    public function scan(string $batch, int $index, UploadedFile $image): array
    {
        $accounts = $this->accounts();
        $labels   = $accounts->map(fn (Account $a) => $this->label($a))->all();
        $parsed   = $this->import->parseImage($image, $this->context($accounts), $labels);
        $account  = $parsed['items'] === null ? null : $this->resolve($parsed['screen'], $accounts, $labels);

        Cache::put($this->key($batch) . ":img:{$index}", [
            'name'       => Str::limit($image->getClientOriginalName(), 80, ''),
            'items'      => $parsed['items'],
            'screen'     => $parsed['screen'],
            'account_id' => $account?->id,
        ], now()->addMinutes(self::TTL_MINUTES));

        Cache::forget($this->key($batch) . ':built');

        return [
            'ok'      => $parsed['items'] !== null,
            'account' => $account?->displayLabel(),
            'count'   => count($parsed['items'] ?? []),
        ];
    }

    /** Asigna (o corrige) la cuenta de una captura */
    public function assign(string $batch, int $index, Account $account): void
    {
        $key = $this->key($batch) . ":img:{$index}";
        $img = Cache::get($key);

        if ($img === null) {
            return;
        }

        $img['account_id'] = $this->import->importTarget($account)->id;
        Cache::put($key, $img, now()->addMinutes(self::TTL_MINUTES));
        Cache::forget($this->key($batch) . ':built');
    }

    /**
     * Arma (o recupera) la revisión del lote:
     * ['accounts' => [account_id => token], 'images' => [index => resumen], 'pairs' => n]
     */
    public function build(string $batch): ?array
    {
        $meta = Cache::get($this->key($batch));

        if ($meta === null) {
            return null;
        }

        if ($built = Cache::get($this->key($batch) . ':built')) {
            return $built;
        }

        $images = [];

        for ($i = 0; $i < $meta['count']; $i++) {
            if ($img = Cache::get($this->key($batch) . ":img:{$i}")) {
                $images[$i] = $img;
            }
        }

        $accounts = Account::whereIn('id', collect($images)->pluck('account_id')->filter()->unique())->get()->keyBy('id');
        $tokens   = [];
        $rows     = [];

        // Un borrador por cuenta, con el mismo proceso que la importación de una sola cuenta
        foreach (collect($images)->filter(fn ($img) => $img['items'] !== null && isset($accounts[$img['account_id']]))
            ->groupBy('account_id') as $accountId => $group) {
            $account            = $accounts[$accountId];
            $tokens[$accountId] = $this->import->prepare($account, $group->map(fn ($img) => [
                'items' => $img['items'], 'screen' => $img['screen'],
            ])->values()->all());
            $rows[$accountId] = $this->import->draft($account, $tokens[$accountId]) ?? [];
        }

        $pairs = $this->pairTransfers($rows, $accounts);

        foreach ($tokens as $accountId => $token) {
            $this->import->putDraft($accounts[$accountId], $token, $rows[$accountId]);
        }

        $built = [
            'accounts' => $tokens,
            'pairs'    => $pairs,
            'images'   => collect($images)->map(fn ($img) => [
                'name'       => $img['name'],
                'ok'         => $img['items'] !== null,
                'count'      => count($img['items'] ?? []),
                'account_id' => $img['account_id'],
                'title'      => $img['screen']['title'] ?? null,
                'sample'     => collect($img['items'] ?? [])->take(2)->pluck('description')->all(),
            ])->all(),
        ];

        Cache::put($this->key($batch) . ':built', $built, now()->addMinutes(self::TTL_MINUTES));

        return $built;
    }

    /**
     * Registra lo confirmado de cada cuenta. $input: [account_id => renglones].
     * Devuelve los totales sumados de todas las cuentas.
     */
    public function store(string $batch, array $input): array
    {
        $built  = $this->build($batch) ?? ['accounts' => []];
        $totals = ['created' => 0, 'linked' => 0, 'applied' => 0, 'adjusted' => 0, 'pending' => 0, 'reconciled' => 0];

        foreach ($built['accounts'] as $accountId => $token) {
            $account = Account::find($accountId);

            if ($account === null || empty($input[$accountId])) {
                continue;
            }

            foreach ($this->import->store($account, $token, $input[$accountId]) as $k => $n) {
                $totals[$k] += $n;
            }
        }

        $this->forget($batch);

        return $totals;
    }

    public function forget(string $batch): void
    {
        $meta = Cache::pull($this->key($batch));
        Cache::forget($this->key($batch) . ':built');

        for ($i = 0; $i < ($meta['count'] ?? 0); $i++) {
            Cache::forget($this->key($batch) . ":img:{$i}");
        }
    }

    /**
     * Une salidas y llegadas entre cuentas del lote: mismo monto, cuentas distintas
     * y a no más de PAIR_DAYS días. La salida se vuelve la transferencia; la llegada
     * queda desmarcada como «la otra mitad». Devuelve cuántas se unieron.
     */
    private function pairTransfers(array &$rows, Collection $accounts): int
    {
        $free = fn (array $r) => ! $r['duplicate'] && ! ($r['undated'] ?? false) && empty($r['twin']) && empty($r['recurring'])
            && empty($r['counterparty_account_id']);

        $outs = [];
        $ins  = [];

        foreach ($rows as $accountId => $list) {
            foreach ($list as $i => $r) {
                if (! $free($r)) {
                    continue;
                }

                if (in_array($r['type'], ['expense', 'transfer_out'], true)) {
                    $outs[] = [$accountId, $i];
                } elseif (in_array($r['type'], ['income', 'transfer_in'], true)) {
                    $ins[] = [$accountId, $i];
                }
            }
        }

        $used  = [];
        $pairs = 0;

        foreach ($outs as [$from, $i]) {
            $out  = $rows[$from][$i];
            $best = null;
            $gap  = PHP_INT_MAX;

            foreach ($ins as $k => [$to, $j]) {
                $in = $rows[$to][$j];

                if (isset($used[$k]) || $to === $from || bccomp($in['amount'], $out['amount'], 2) !== 0) {
                    continue;
                }

                $days = (int) abs(Carbon::parse($in['date'])->diffInDays(Carbon::parse($out['date'])));

                if ($days <= self::PAIR_DAYS && $days < $gap) {
                    [$best, $gap] = [$k, $days];
                }
            }

            if ($best === null) {
                continue;
            }

            $used[$best] = true;
            [$to, $j]    = $ins[$best];
            $in          = $rows[$to][$j];

            $rows[$from][$i] = array_merge($out, [
                'type'                    => 'transfer_out',
                'counterparty_account_id' => $to,
                'category_id'             => null,
                'category_source'         => null,
                'source_id'               => null,
                'source_name'             => null,
                'pair'                    => [
                    'account'     => $accounts[$to]->displayLabel(),
                    'description' => $in['description'],
                    'date'        => $in['date'],
                ],
            ]);

            $rows[$to][$j]['paired'] = [
                'account'     => $accounts[$from]->displayLabel(),
                'description' => $out['description'],
            ];

            $pairs++;
        }

        return $pairs;
    }

    /**
     * Elige la cuenta de una captura: la que nombró el lector si es del banco que
     * reconoció; si no, la única cuenta de ese banco, o la que usa ese título de
     * pantalla. En Nu la lista de las cajitas es la de débito.
     */
    private function resolve(array $screen, Collection $accounts, array $labels): ?Account
    {
        $app     = $screen['app'] ?? null;
        $index   = $screen['account'] ?? null ? array_search($screen['account'], $labels, true) : false;
        $account = $index === false ? null : $accounts->values()[$index];

        if ($account && $app && $account->institution !== $app) {
            $account = null;
        }

        if ($account === null && $app) {
            $pool    = $accounts->where('institution', $app)->values();
            $title   = $this->normalize($screen['title'] ?? '');
            $account = $pool->count() === 1 ? $pool->first()
                : ($title === '' ? null : $pool->first(fn (Account $a) => $a->statement_title && $this->normalize($a->statement_title) === $title));
        }

        return $account ? $this->import->importTarget($account) : null;
    }

    /** Pistas de lectura de cada banco que Hans tiene, para una captura de banco desconocido */
    private function context(Collection $accounts): string
    {
        $hints = $accounts->groupBy('institution')
            ->map(fn (Collection $group) => $group->sortBy(fn (Account $a) => $a->type === Account::TYPE_DEBIT ? 0 : 1)->first())
            ->map(fn (Account $a) => trim($this->import->accountHint($a)))
            ->filter()
            ->map(fn (string $hint, string $institution) => '[' . (Account::INSTITUTION_LABELS[$institution] ?? $institution) . '] ' . $hint);

        return 'No sé de antemano de qué banco ni de qué cuenta es la captura: identifícalo por el logo, los colores, el título y la terminación. '
            . 'Lee los movimientos según las reglas del banco que reconozcas. ' . $hints->implode(' ');
    }

    private function normalize(string $title): string
    {
        return trim(preg_replace('/\s+/', ' ', mb_strtolower(Str::ascii($title))));
    }

    private function key(string $batch): string
    {
        return "bulk_import:{$batch}";
    }
}
