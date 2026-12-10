<?php

namespace App\Services;

use App\Models\ForecastRun;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiAdvisoryService
{
    /**
     * Generate farmer-friendly executive summary and prioritized recommendations
     * from a SARIMA forecast result. Uses Google Gemini API when GEMINI_API_KEY is set,
     * and falls back seamlessly to a data-driven offline advisor otherwise.
     *
     * @param  array<string, mixed>  $sarimaResult
     * @param  array<string, mixed>  $context
     * @return array{
     *     provider: string,
     *     model: string,
     *     latency_ms: int,
     *     summary: string,
     *     recommendations: list<array{title: string, detail: string, priority: string}>
     * }
     */
    public function generateInsights(
        array $sarimaResult,
        string $metric,
        string $frequency,
        string $sourceLabel,
        array $context = [],
        string $locale = 'en',
    ): array {
        $apiKey = trim((string) config('services.gemini.api_key', ''));

        if ($apiKey !== '') {
            $geminiResult = $this->callGemini($apiKey, $sarimaResult, $metric, $frequency, $sourceLabel, $context, $locale);
            if ($geminiResult !== null) {
                return $geminiResult;
            }
        }

        return $this->buildOfflineFallback($sarimaResult, $metric, $frequency, $sourceLabel, $context);
    }

    /**
     * Answer a user's question strictly grounded in a specific CaneTrack SARIMA ForecastRun.
     *
     * @return array{
     *     provider: string,
     *     model: string,
     *     latency_ms: int,
     *     answer: string
     * }
     */
    public function answerQuestion(ForecastRun $run, string $question, string $locale = 'en'): array
    {
        $apiKey = trim((string) config('services.gemini.api_key', ''));

        if ($apiKey !== '') {
            $languageInstruction = $locale === 'hil'
                ? 'Respond in clear, natural Hiligaynon (Ilonggo) suitable for Negros Occidental sugarcane farmers, keeping technical terms like SARIMA, MAPE, MAE, RMSE, MT, and PHP readable.'
                : 'Respond in clear, concise English suitable for sugarcane farm managers and academic evaluators.';

            $dataPayload = [
                'scope' => $run->source_label,
                'data_source' => $run->data_source,
                'target_metric' => $run->metricLabel(),
                'unit' => $run->unitShort(),
                'frequency' => $run->frequency,
                'horizon' => $run->horizon,
                'model_used' => $run->model_used,
                'metrics' => $run->metrics ?? [],
                'projected_total' => $run->projectedTotal(),
                'peak_period' => $run->peakForecastPeriod(),
                'recent_historical' => array_slice($run->historical_series ?? [], -8),
                'forecast' => $run->forecast_series ?? [],
            ];

            $prompt = "You are CaneTrack's friendly Sugarcane Farm Advisor for smallholder farmers in Negros Occidental, Philippines.\n"
                ."Answer the user's question using ONLY the SARIMA forecast data below and practical sugarcane farming knowledge.\n"
                ."Rules:\n"
                ."- {$languageInstruction}\n"
                ."- Use plain, everyday words that a smallholder farmer can easily understand. Avoid statistical jargon (avoid words like 'volatility', 'prediction intervals', 'stationarity', 'AIC', or 'vegetative stages' — unless the user specifically asks what MAPE/MAE/RMSE means, in which case explain it in simple everyday terms).\n"
                ."- Keep your answer clear and practical (4–6 sentences, plain text with no markdown headers).\n"
                ."- Cite clear numbers/periods from the forecast data when helpful.\n"
                ."- Treat the forecast as a planning guide rather than an exact guarantee, and close with 1–2 concrete buffer or preparation tips (e.g., setting aside a hauling, labor, or budget allowance based on the expected range or typical error).\n"
                ."- Do NOT invent sugar mill selling prices or weather predictions.\n"
                ."- If the question is completely unrelated to this forecast or sugarcane farming, politely state that you only answer questions about CaneTrack's sugarcane forecasts.\n\n"
                .'FORECAST DATA: '.json_encode($dataPayload)."\n\n"
                .'USER QUESTION: '.$question;

            $gemini = $this->sendGeminiRequest(
                $apiKey,
                [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.4,
                    ],
                ],
                'forecast Q&A'
            );

            if ($gemini !== null) {
                $text = $this->extractNonThoughtText($gemini['json']);
                if ($text !== '') {
                    return [
                        'provider' => 'gemini',
                        'model' => $gemini['model'],
                        'latency_ms' => $gemini['latency_ms'],
                        'answer' => $text,
                    ];
                }
            }
        }

        return $this->buildOfflineAnswer($run, $question);
    }

    /**
     * @param  array<string, mixed>  $sarimaResult
     * @param  array<string, mixed>  $context
     * @return array{provider: string, model: string, latency_ms: int, summary: string, recommendations: list<array{title: string, detail: string, priority: string}>}|null
     */
    private function callGemini(
        string $apiKey,
        array $sarimaResult,
        string $metric,
        string $frequency,
        string $sourceLabel,
        array $context,
        string $locale,
    ): ?array {
        $unit = $metric === ForecastRun::METRIC_EXPENSES_PHP ? 'PHP' : 'Metric Tons (MT)';
        $metricName = ForecastRun::METRICS[$metric] ?? $metric;
        $languageNote = $locale === 'hil'
            ? 'Write both the summary and all recommendations in clear, natural Hiligaynon (Ilonggo) for Negros Occidental farmers (keep technical labels like SARIMA, MAPE, MT, PHP as-is).'
            : 'Write in clear, concise English.';

        $promptPayload = [
            'system_context' => 'CaneTrack Sugarcane Production & Harvest Monitoring System (Negros Occidental, Philippines)',
            'scope' => $sourceLabel,
            'metric' => $metricName,
            'unit' => $unit,
            'frequency' => $frequency,
            'model_used' => $sarimaResult['model_used'] ?? 'SARIMA',
            'metrics' => $sarimaResult['metrics'] ?? [],
            'recent_historical' => array_slice($sarimaResult['historical_series'] ?? [], -12),
            'forecast' => $sarimaResult['forecast_series'] ?? [],
            'farm_context' => $context,
        ];

        $prompt = "You are a friendly, practical agricultural advisor helping smallholder sugarcane farmers in Negros Occidental, Philippines.\n"
            ."{$languageNote}\n"
            ."Analyze the forecast data below and write in SIMPLE, PLAIN, EVERYDAY LANGUAGE that any farmer can easily understand.\n"
            ."IMPORTANT STYLE RULES:\n"
            ."- Avoid technical/statistical jargon like 'SARIMA', 'MAPE', 'WAPE', 'AIC', 'volatility', 'confidence intervals', 'prediction intervals', 'buffer working capital', or 'vegetative stages'.\n"
            ."- Instead, translate them into simple words: e.g., 'expected harvest range', 'past harvests changed a lot from year to year', 'set aside extra cash', 'early growing months', 'fairly reliable estimate' or 'rough estimate'.\n"
            ."- Keep titles short and action-oriented (e.g., 'Book Hauling Trucks Early for Q1', 'Save Extra Budget for Busy Months').\n"
            ."- Do NOT invent sugar mill selling prices or weather forecasts.\n\n"
            ."Return ONLY valid JSON with this exact schema (no markdown fences):\n"
            ."{\n"
            ."  \"summary\": \"4-5 clear, plain-language sentences that specifically cite: (1) the exact total projected amount across the upcoming periods and whether it is higher, lower, or steady compared to recent periods, (2) the exact peak period, its expected figure, and its low-to-high expected range, (3) the quietest/lowest period and its expected figure, (4) the top recent farm cost driver if provided in farm_context, and (5) a simple verdict on how reliable the estimate is based on past accuracy.\",\n"
            ."  \"recommendations\": [\n"
            ."    {\"title\": \"Simple Action Title\", \"detail\": \"1-2 plain, practical sentences about budgeting, hauling and tapas-karga labor, fertilizer timing, or deciding between keeping ratoon cane vs. replanting/resting a plot.\", \"priority\": \"high|medium|info\"}\n"
            ."  ]\n"
            ."}\n"
            ."Provide 3 to 4 concrete recommendations grounded in the numbers.\n\n"
            .'DATA: '.json_encode($promptPayload);

        $gemini = $this->sendGeminiRequest(
            $apiKey,
            [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.45,
                    'responseMimeType' => 'application/json',
                ],
            ],
            'forecast advisory'
        );

        if ($gemini === null) {
            return null;
        }

        $text = $this->extractNonThoughtText($gemini['json']);
        $text = trim(preg_replace('/^```(?:json)?|```$/m', '', $text) ?? $text);
        $parsed = json_decode($text, true);

        if (! is_array($parsed) || empty($parsed['summary']) || ! is_array($parsed['recommendations'] ?? null)) {
            return null;
        }

        $recommendations = [];
        foreach (array_slice($parsed['recommendations'], 0, 5) as $item) {
            if (! is_array($item) || empty($item['title']) || empty($item['detail'])) {
                continue;
            }
            $priority = in_array($item['priority'] ?? '', ['high', 'medium', 'info'], true)
                ? (string) $item['priority']
                : 'medium';
            $recommendations[] = [
                'title' => (string) $item['title'],
                'detail' => (string) $item['detail'],
                'priority' => $priority,
            ];
        }

        if ($recommendations === []) {
            return null;
        }

        return [
            'provider' => 'gemini',
            'model' => $gemini['model'],
            'latency_ms' => $gemini['latency_ms'],
            'summary' => trim((string) $parsed['summary']),
            'recommendations' => $recommendations,
        ];
    }

    /**
     * Send a request to Google Gemini with automatic retry on transient overload (503/429)
     * and seamless fallback across configured backup Gemini models.
     *
     * @param  array<string, mixed>  $payload
     * @return array{model: string, json: mixed, latency_ms: int}|null
     */
    private function sendGeminiRequest(string $apiKey, array $payload, string $contextLabel): ?array
    {
        $primary = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite'));
        $fallbacks = (array) config('services.gemini.fallback_models', ['gemini-2.5-flash-lite', 'gemini-2.5-flash']);

        $models = array_values(array_unique(array_filter(array_merge([$primary], $fallbacks), fn ($m) => is_string($m) && trim($m) !== '')));
        $start = microtime(true);

        foreach ($models as $index => $model) {
            $attempts = $index === 0 ? 2 : 1;

            for ($attempt = 1; $attempt <= $attempts; $attempt++) {
                try {
                    $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
                    $response = Http::timeout(25)
                        ->withHeaders([
                            'Content-Type' => 'application/json',
                            'x-goog-api-key' => $apiKey,
                        ])
                        ->post($endpoint, $payload);

                    if ($response->successful()) {
                        return [
                            'model' => $model,
                            'json' => $response->json(),
                            'latency_ms' => (int) round((microtime(true) - $start) * 1000),
                        ];
                    }

                    $status = $response->status();
                    Log::warning("Gemini API returned non-200 status for CaneTrack {$contextLabel}.", [
                        'status' => $status,
                        'model' => $model,
                        'attempt' => $attempt,
                    ]);

                    // Auth/bad-request errors won't be fixed by trying backup models
                    if (in_array($status, [400, 401, 403], true)) {
                        return null;
                    }

                    // Transient overload / rate-limit: brief pause before retrying primary once
                    if ($attempt < $attempts && in_array($status, [429, 500, 502, 503, 504], true)) {
                        if (! app()->runningUnitTests()) {
                            usleep(300_000);
                        }

                        continue;
                    }

                    // Otherwise move on to the next fallback Gemini model
                    break;
                } catch (\Throwable $e) {
                    Log::warning("Gemini API {$contextLabel} request failed.", [
                        'model' => $model,
                        'attempt' => $attempt,
                        'message' => $e->getMessage(),
                    ]);

                    if ($attempt < $attempts) {
                        if (! app()->runningUnitTests()) {
                            usleep(300_000);
                        }

                        continue;
                    }

                    break;
                }
            }
        }

        return null;
    }

    private function extractNonThoughtText(mixed $payload): string
    {
        $parts = data_get($payload, 'candidates.0.content.parts', []);
        $text = '';
        if (is_array($parts)) {
            foreach ($parts as $part) {
                if (is_array($part) && empty($part['thought']) && ! empty($part['text'])) {
                    $text = (string) $part['text'];
                }
            }
        }

        return trim($text);
    }

    /**
     * @return array{provider: string, model: string, latency_ms: int, answer: string}
     */
    private function buildOfflineAnswer(ForecastRun $run, string $question): array
    {
        $isExpense = $run->target_metric === ForecastRun::METRIC_EXPENSES_PHP;
        $fmt = fn (float $v): string => $isExpense
            ? 'PHP '.number_format($v, 2)
            : number_format($v, 2).' MT';

        $peak = $run->peakForecastPeriod();
        $metrics = $run->metrics ?? [];
        $pctLabel = (string) ($metrics['pct_metric_label'] ?? 'MAPE');
        $mape = $metrics['mape'] ?? null;
        $rating = (string) ($metrics['accuracy_rating'] ?? 'Not Available');
        $q = strtolower($question);

        if (str_contains($q, 'mape') || str_contains($q, 'wape') || str_contains($q, 'accura') || str_contains($q, 'error')) {
            $answer = sprintf(
                'This %s model achieved a backtest %s of %s (%s), with MAE of %s and RMSE of %s across the last %d actual periods. Under the Lewis (1982) scale, lower percentage error means predictions tracked historical seasonality closely.',
                $run->model_used,
                $pctLabel,
                $mape !== null ? number_format((float) $mape, 2).'%' : 'N/A',
                $rating,
                $fmt((float) ($metrics['mae'] ?? 0)),
                $fmt((float) ($metrics['rmse'] ?? 0)),
                (int) ($metrics['test_periods'] ?? 0),
            );
        } elseif (str_contains($q, 'ratoon') || str_contains($q, 'replant') || str_contains($q, 'fallow')) {
            $answer = sprintf(
                'With a projected %d-period total of %s for %s, monitor plot-level yield trends against rising expenses. If a ratoon plot shows declining yields compared to the %s peak (%s), prioritize off-peak fertilization or plan replanting with fresh Plant Cane.',
                $run->horizon,
                $fmt($run->projectedTotal()),
                $run->source_label,
                $peak ? $peak['period'] : 'projected',
                $peak ? $fmt((float) $peak['forecast']) : 'projected level',
            );
        } else {
            $answer = sprintf(
                'For %s, %s projects a cumulative total of %s across the next %d periods, peaking in %s at %s (95%% CI: %s – %s). Prepare hauling trucks, tapas-karga labor, and working capital ahead of that peak period.',
                $run->source_label,
                $run->model_used,
                $fmt($run->projectedTotal()),
                $run->horizon,
                $peak ? $peak['period'] : 'the upcoming cycle',
                $peak ? $fmt((float) $peak['forecast']) : $fmt(0),
                $peak ? $fmt((float) $peak['lower']) : $fmt(0),
                $peak ? $fmt((float) $peak['upper']) : $fmt(0),
            );
        }

        return [
            'provider' => 'offline_fallback',
            'model' => 'canetrack-offline-advisor',
            'latency_ms' => 15,
            'answer' => $answer,
        ];
    }

    /**
     * Deterministic, data-driven agricultural advisor used when offline or when no API key is configured.
     *
     * @param  array<string, mixed>  $sarimaResult
     * @param  array<string, mixed>  $context
     * @return array{provider: string, model: string, latency_ms: int, summary: string, recommendations: list<array{title: string, detail: string, priority: string}>}
     */
    private function buildOfflineFallback(
        array $sarimaResult,
        string $metric,
        string $frequency,
        string $sourceLabel,
        array $context,
    ): array {
        $historical = $sarimaResult['historical_series'] ?? [];
        $forecast = $sarimaResult['forecast_series'] ?? [];
        $metrics = $sarimaResult['metrics'] ?? [];
        $isExpense = $metric === ForecastRun::METRIC_EXPENSES_PHP;
        $unit = $isExpense ? 'PHP' : 'MT';

        $fcCollection = collect($forecast);
        $histCollection = collect($historical);

        $projectedTotal = round((float) $fcCollection->sum('forecast'), 2);
        $projectedAvg = round((float) ($fcCollection->avg('forecast') ?? 0), 2);
        $recentSlice = $histCollection->slice(-count($forecast));
        $recentAvg = round((float) ($recentSlice->avg('value') ?? 0), 2);

        $pctChange = $recentAvg > 0
            ? round((($projectedAvg - $recentAvg) / $recentAvg) * 100, 1)
            : 0.0;

        /** @var array{period: string, forecast: float, lower: float, upper: float}|null $peak */
        $peak = $fcCollection->sortByDesc('forecast')->first();
        /** @var array{period: string, forecast: float, lower: float, upper: float}|null $trough */
        $trough = $fcCollection->sortBy('forecast')->first();

        $fmt = fn (float $val): string => $isExpense
            ? 'PHP '.number_format($val, 2)
            : number_format($val, 2).' MT';

        $direction = $pctChange > 2 ? "an upward trend (+{$pctChange}%)"
            : ($pctChange < -2 ? "a downward trend ({$pctChange}%)" : 'a stable trajectory');

        $pctLabel = (string) ($metrics['pct_metric_label'] ?? 'MAPE');
        $mapeText = isset($metrics['mape']) && $metrics['mape'] !== null
            ? "Backtesting yielded a {$pctLabel} of {$metrics['mape']}% ({$metrics['accuracy_rating']})."
            : 'Model reliability metrics were computed from available historical records.';

        $summary = sprintf(
            'For %s, %s projects a total of %s across the next %d %s periods, indicating %s compared to recent averages. %s',
            $sourceLabel,
            (string) ($sarimaResult['model_used'] ?? 'SARIMA'),
            $fmt($projectedTotal),
            count($forecast),
            $frequency === ForecastRun::FREQ_QUARTERLY ? 'quarterly' : 'monthly',
            $direction,
            $mapeText,
        );

        $recommendations = [];

        if ($peak !== null) {
            $recommendations[] = $isExpense
                ? [
                    'title' => "Prepare Working Capital for Peak Spend ({$peak['period']})",
                    'detail' => "Expenses are projected to peak in {$peak['period']} at {$fmt((float) $peak['forecast'])} (range: {$fmt((float) $peak['lower'])} – {$fmt((float) $peak['upper'])}). Reserve liquidity early for labor, hauling, and fertilizer procurement.",
                    'priority' => 'high',
                ]
                : [
                    'title' => "Schedule Hauling & Tapas-Karga Ahead of Peak ({$peak['period']})",
                    'detail' => "Harvest output is projected to peak in {$peak['period']} at {$fmt((float) $peak['forecast'])} (95% CI: {$fmt((float) $peak['lower'])} – {$fmt((float) $peak['upper'])}). Coordinate cane trucks and cutting crews in advance to avoid milling queue delays.",
                    'priority' => 'high',
                ];
        }

        if ($trough !== null && $peak !== null && $trough['period'] !== $peak['period']) {
            $recommendations[] = $isExpense
                ? [
                    'title' => "Optimize Bulk Purchasing During Low-Spend Period ({$trough['period']})",
                    'detail' => "Lower operational spend is expected around {$trough['period']} ({$fmt((float) $trough['forecast'])}). Use this window to negotiate cooperative discounts on fertilizers and farm supplies.",
                    'priority' => 'medium',
                ]
                : [
                    'title' => "Plan Ratoon Maintenance During Off-Peak Window ({$trough['period']})",
                    'detail' => "Lower harvest volume is forecast in {$trough['period']} ({$fmt((float) $trough['forecast'])}). Prioritize off-barring, weeding, soil conditioning, and fertilizer application for active ratoon plots during this quieter period.",
                    'priority' => 'medium',
                ];
        }

        if (! empty($context['top_expense_category'])) {
            $recommendations[] = [
                'title' => "Monitor Top Cost Driver: {$context['top_expense_category']}",
                'detail' => "Recent CaneTrack records show {$context['top_expense_category']} as the largest expense share. Track per-hectare efficiency against projected {$unit} outputs to protect net farm margins.",
                'priority' => 'medium',
            ];
        }

        $isFallback = (bool) ($sarimaResult['is_fallback'] ?? false);
        $recommendations[] = [
            'title' => $isFallback ? 'Continue Recording Monthly Data for Full Seasonal SARIMA' : 'Re-run Forecast After Each Milling Month',
            'detail' => $isFallback
                ? 'Logging at least 24 consecutive months (or 8 quarters) of farm records in CaneTrack will unlock full seasonal SARIMA accuracy.'
                : 'Keep logging weighbridge harvest tickets and direct expenses promptly in CaneTrack so future SARIMA runs adapt quickly to weather or input changes.',
            'priority' => 'info',
        ];

        return [
            'provider' => 'offline_fallback',
            'model' => 'canetrack-offline-advisor',
            'latency_ms' => 15,
            'summary' => $summary,
            'recommendations' => $recommendations,
        ];
    }
}
