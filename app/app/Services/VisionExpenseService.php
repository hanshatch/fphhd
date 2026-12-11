<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Lee screenshots de cargos/abonos (estados de cuenta, apps bancarias)
 * con el modelo de visión de OpenAI y devuelve los movimientos detectados.
 */
class VisionExpenseService
{
    private const MAX_ITEMS = 10;

    public function isConfigured(): bool
    {
        return (bool) config('services.openai.api_key');
    }

    /** Lo que se alcanzó a identificar de la última captura: título de pantalla y banco */
    public array $lastScreen = ['title' => null, 'app' => null, 'account' => null];

    /**
     * Devuelve lista de movimientos:
     * [['amount' => "129.00", 'description' => ..., 'date' => "Y-m-d"|null,
     *   'type' => 'expense'|'income', 'category' => nombre|null], ...]
     * o null si la imagen no se pudo analizar.
     */
    public function parseCharges(
        string $imageBase64,
        string $mimeType,
        array $expenseCategories,
        array $incomeCategories,
        ?string $caption = null,
        int $maxItems = self::MAX_ITEMS,
        array $apps = [],
        array $accounts = [],
    ): ?array {
        $this->lastScreen = ['title' => null, 'app' => null, 'account' => null];

        if (! $this->isConfigured()) {
            return null;
        }

        $system = 'Eres el lector de estados de cuenta de una app de finanzas personales en español de México. '
            . 'La imagen es un screenshot de cargos/abonos de una tarjeta o cuenta bancaria. '
            . 'Extrae SOLO los movimientos individuales (ignora saldos, totales, límites de crédito y anuncios) '
            . 'y responde SOLO un objeto JSON: {"charges": [{"amount", "description", "date", "type", "category"}]}. '
            . 'Reglas: "amount" string decimal positivo con 2 decimales, sin símbolo ni comas. '
            . '"description" el concepto del renglón capitalizado, completo: conserva folios y referencias (ej. "Pago De Servicio 282576 A Tb 54823690"). '
            . '"date" fecha del movimiento YYYY-MM-DD o null si no es visible; hoy es ' . now()->toDateString() . '. '
            . 'Si la fecha no trae año (ej. "24-sep." o "24 Sep"), usa el año actual, o el anterior si así quedaría en el futuro; '
            . 'nunca uses la fecha de hoy en lugar de la fecha impresa. '
            . 'Si la lista agrupa los movimientos bajo un encabezado de fecha, todos los renglones de ese grupo llevan esa fecha. '
            . 'Incluye TODOS los renglones, cargos y abonos por igual. '
            . '"type": "expense" si es cargo/compra/descuento, "income" si es abono/depósito/pago recibido. '
            . 'Para gastos, "category" debe ser exactamente uno de: ' . implode(', ', $expenseCategories) . '; '
            . 'para abonos, uno de: ' . implode(', ', $incomeCategories) . '; o null si ninguno aplica. '
            . 'Si no hay movimientos legibles responde {"charges": []}. '
            . 'Agrega al objeto "title": el título de la pantalla tal como aparece en el encabezado (ej. "Inversión", "Apartado Open", "Tus movimientos") o null si no se ve'
            . ($apps === [] ? '.' : '; y "app": de qué banco o app es la captura, exactamente uno de: ' . implode(', ', $apps)
                . ', o null si no se puede saber con certeza por el logo, el nombre o el diseño.')
            . ($accounts === [] ? '' : ' Agrega también "account": de cuál de estas cuentas del usuario es la captura, exactamente una de: '
                . implode(' | ', $accounts) . '. Distíngüelas por el banco, el nombre del producto (débito, tarjeta de crédito, inversión, cajita) '
                . 'y la terminación de la cuenta o tarjeta que se vea en la pantalla; null si no se puede saber con certeza.');

        $userContent = [];

        if ($caption !== null && trim($caption) !== '') {
            $userContent[] = ['type' => 'text', 'text' => 'Contexto del usuario: ' . $caption];
        }

        $userContent[] = [
            'type'      => 'image_url',
            'image_url' => ['url' => "data:{$mimeType};base64,{$imageBase64}"],
        ];

        try {
            $response = Http::withToken(config('services.openai.api_key'))
                ->timeout(45)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model'           => config('services.openai.statement_model'),
                    'messages'        => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $userContent],
                    ],
                    'response_format' => ['type' => 'json_object'],
                    'temperature'     => 0,
                    'max_tokens'      => max(1500, $maxItems * 80),
                ]);
        } catch (\Throwable $e) {
            Log::warning('OpenAI Vision: error de conexión', ['error' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('OpenAI Vision: respuesta no exitosa', ['status' => $response->status(), 'body' => $response->body()]);

            return null;
        }

        $content = $response->json('choices.0.message.content');
        $data    = is_string($content) ? json_decode($content, true) : null;

        if (! is_array($data) || ! is_array($data['charges'] ?? null)) {
            return null;
        }

        $this->lastScreen = [
            'title' => is_string($data['title'] ?? null) ? trim($data['title']) ?: null : null,
            'app'   => is_string($data['app'] ?? null) && in_array($data['app'], $apps, true) ? $data['app'] : null,
            'account' => is_string($data['account'] ?? null) && in_array(trim($data['account']), $accounts, true) ? trim($data['account']) : null,
        ];

        $items = [];

        foreach (array_slice($data['charges'], 0, $maxItems) as $charge) {
            $amount = parse_money($charge['amount'] ?? null);

            if ($amount === null || bccomp($amount, '0.00', 2) <= 0) {
                continue;
            }

            $items[] = [
                'amount'      => $amount,
                'description' => trim((string) ($charge['description'] ?? '')) ?: 'Cargo',
                'date'        => $charge['date'] ?? null,
                'type'        => ($charge['type'] ?? 'expense') === 'income' ? 'income' : 'expense',
                'category'    => $charge['category'] ?? null,
            ];
        }

        return $items;
    }
}
