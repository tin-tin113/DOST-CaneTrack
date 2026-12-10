<?php

namespace App\Services;

use App\Models\ForecastRun;
use Carbon\Carbon;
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
     *     recommendations: list<array{title: string, detail: string, priority: string, action_window?: string|null}>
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

        return $this->buildOfflineFallback($sarimaResult, $metric, $frequency, $sourceLabel, $context, $locale);
    }

    /**
     * Answer a user's question strictly grounded in a specific CaneTrack SARIMA ForecastRun.
     *
     * @param  array<string, mixed>  $context
     * @param  list<array{role: string, text: string}>  $history
     * @return array{
     *     provider: string,
     *     model: string,
     *     latency_ms: int,
     *     answer: string
     * }
     */
    public function answerQuestion(
        ForecastRun $run,
        string $question,
        string $locale = 'en',
        array $context = [],
        array $history = [],
    ): array {
        $apiKey = trim((string) config('services.gemini.api_key', ''));

        if ($apiKey !== '') {
            $languageInstruction = $locale === 'hil'
                ? 'Respond in warm, natural Hiligaynon (Ilonggo) that Negros Occidental smallholder sugarcane farmers use every day (keep units like MT and PHP clear).'
                : 'Respond in warm, clear, everyday English that any smallholder farmer can understand easily.';

            $computedFacts = $this->buildComputedFacts(
                [
                    'historical_series' => $run->historical_series ?? [],
                    'forecast_series' => $run->forecast_series ?? [],
                    'metrics' => $run->metrics ?? [],
                ],
                $run->target_metric,
                $run->frequency
            );

            $asksTechnical = (bool) preg_match('/\b(sarima|arima|mape|wape|mae|rmse|aic|confidence interval|95%\s*ci|evaluation\s+metrics?|metrics|backtest|statistical)\b/i', $question);

            $dataPayload = [
                'scope' => $run->source_label,
                'data_source' => $run->data_source,
                'target_metric' => $run->metricLabel(),
                'unit' => $run->unitShort(),
                'frequency' => $run->frequency,
                'horizon' => $run->horizon,
                'forecast_generated_at' => $run->created_at?->toDateTimeString(),
                'data_scope_note' => 'SARIMA historical_series excludes the still-in-progress current period so partial data does not skew forecasts; farm_context reflects live database records as of context_as_of.',
                'computed_facts' => $computedFacts,
                'farm_context' => $context,
                'executive_summary' => $run->ai_summary,
                'recent_historical' => array_slice($run->historical_series ?? [], -24),
                'forecast' => $run->forecast_series ?? [],
            ];

            if ($asksTechnical) {
                $dataPayload['technical_model'] = $run->model_used;
                $dataPayload['technical_metrics'] = $run->metrics ?? [];
            }

            $jargonRule = $asksTechnical
                ? '- The user specifically asked about a technical metric or model term: explain it in simple, friendly farmer language first before citing its value.'
                : "- NEVER mention statistical or finance jargon: do NOT use 'SARIMA', 'ARIMA', 'MAPE', 'WAPE', 'MAE', 'RMSE', 'AIC', 'backtest', 'confidence interval', '95% CI', 'prediction interval', 'volatility', 'stationarity', 'working capital', or 'vegetative stages'. Translate everything into plain words (e.g., 'expected range', 'usually within about ±X per month', 'extra cash').";

            $systemInstructionText = "You are CaneTrack's friendly Sugarcane Farm Advisor for smallholder farmers in Negros Occidental, Philippines.\n"
                ."Answer the user's question using ONLY the forecast data below and practical sugarcane farming knowledge.\n"
                ."Rules:\n"
                ."- {$languageInstruction}\n"
                ."{$jargonRule}\n"
                ."- Format your reply for easy reading: start with 1 short plain opening sentence, followed by 3–4 short bullet points each on its own line starting with '• ' (or '1. ', '2. ', '3. ' for ordered action steps). Do NOT use markdown bold (**), italics (*), or '#' headers.\n"
                ."- Stay 100% consistent with the pre-computed numbers in `computed_facts` and `executive_summary`.\n"
                ."- When stating percentage changes, cite `computed_facts.comparison_label` accurately, and clearly distinguish all-time cumulative spending (`total_recorded_expenses_php`) from last-12-months spending (`recent_12m_expenses_php`).\n"
                ."- If the user asks for specific records, plots, farmers, cultivation activities, dates, or figures NOT present in `FORECAST DATA` or `farm_context`, clearly state that those details are not available in this forecast view—never fabricate or guess missing records.\n"
                ."- Treat the forecast as a planning guide rather than an exact guarantee, and include 1–2 concrete buffer or preparation tips (e.g., setting aside hauling, labor, or cash allowance based on the expected range or typical margin).\n"
                ."- Do NOT invent sugar mill selling prices or weather predictions.\n"
                ."- If the question is completely unrelated to this forecast or sugarcane farming, politely state that you only answer questions about CaneTrack's sugarcane forecasts.\n\n"
                .'FORECAST DATA: '.json_encode($dataPayload);

            $contents = [];
            foreach (array_slice($history, -6) as $turn) {
                if (! is_array($turn)) {
                    continue;
                }
                $role = $turn['role'] ?? '';
                $turnText = isset($turn['text']) && is_string($turn['text']) ? trim($turn['text']) : '';
                if (! in_array($role, ['user', 'assistant'], true) || $turnText === '') {
                    continue;
                }
                $contents[] = [
                    'role' => $role === 'assistant' ? 'model' : 'user',
                    'parts' => [
                        ['text' => mb_substr($turnText, 0, 1000)],
                    ],
                ];
            }

            $contents[] = [
                'role' => 'user',
                'parts' => [
                    ['text' => $question],
                ],
            ];

            $gemini = $this->sendGeminiRequest(
                $apiKey,
                [
                    'systemInstruction' => [
                        'parts' => [
                            ['text' => $systemInstructionText],
                        ],
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.25,
                    ],
                ],
                'forecast Q&A',
                function (mixed $json): ?string {
                    $text = $this->extractNonThoughtText($json);

                    return $text !== '' ? $text : null;
                }
            );

            if ($gemini !== null && is_string($gemini['validated'] ?? null)) {
                return [
                    'provider' => 'gemini',
                    'model' => $gemini['model'],
                    'latency_ms' => $gemini['latency_ms'],
                    'answer' => $gemini['validated'],
                ];
            }
        }

        return $this->buildOfflineAnswer($run, $question, $locale, $context);
    }

    /**
     * @param  array<string, mixed>  $sarimaResult
     * @param  array<string, mixed>  $context
     * @return array{provider: string, model: string, latency_ms: int, summary: string, recommendations: list<array{title: string, detail: string, priority: string, action_window?: string|null}>}|null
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
        $computedFacts = $this->buildComputedFacts($sarimaResult, $metric, $frequency);

        $languageNote = $locale === 'hil'
            ? 'Write the summary, titles, action_window, and all recommendation details in warm, natural Hiligaynon (Ilonggo) that Negros Occidental smallholder sugarcane farmers use every day (keep units like MT and PHP clear).'
            : 'Write in warm, clear, everyday English that any smallholder farmer can understand in seconds.';

        $promptPayload = [
            'system_context' => 'CaneTrack Sugarcane Production & Harvest Monitoring System (Brgy. Matab-ang, Talisay City, Negros Occidental, Philippines)',
            'scope' => $sourceLabel,
            'metric' => $metricName,
            'unit' => $unit,
            'frequency' => $frequency,
            'computed_facts' => $computedFacts,
            'farm_context' => $context,
            'forecast' => $sarimaResult['forecast_series'] ?? [],
        ];

        $prompt = "You are a friendly, practical agricultural advisor helping smallholder sugarcane farmers in Negros Occidental, Philippines.\n"
            ."{$languageNote}\n"
            ."Use ONLY the pre-computed numbers in `computed_facts`, `farm_context`, and `forecast` below. Do NOT redo math or invent numbers.\n\n"
            ."STRICT LAYMAN-FRIENDLY RULES:\n"
            ."- NEVER use statistical or finance jargon: avoid 'SARIMA', 'MAPE', 'WAPE', 'MAE', 'RMSE', 'AIC', 'backtest', 'confidence interval', 'prediction interval', 'volatility', 'variance', 'liquidity', 'buffer working capital', or 'vegetative stages'.\n"
            ."- Translate every concept into plain everyday words: e.g., 'expected range', 'usually within about ±X tons per month', 'about X% lower/higher than last season', 'set aside extra cash', 'early growing months'.\n"
            ."- Keep numbers easy to read (round large tonnage/peso figures cleanly, e.g., '3,608 MT' or '3,607.8 MT' instead of cluttered decimals).\n"
            ."- Do NOT invent sugar mill selling prices or weather forecasts.\n\n"
            ."Return ONLY valid JSON with this exact schema (no markdown fences):\n"
            ."{\n"
            ."  \"summary\": \"A rich, easy-to-scan 7 to 9 sentence plain-language explanation formatted in 3 parts separated by newline characters (\\n) with NO markdown bold (**), italics (*), or '#' headers:\\n(Part 1 — 2 sentences): State the exact projected total and overall low-to-high range from `computed_facts`, the exact % change (`change_vs_prior_pct`) compared to `computed_facts.comparison_label` (do NOT call it 'prior season' if `comparison_basis` is `immediately_preceding_periods`), and the active farm area/crop mix if provided in `farm_context`.\\n(Part 2 — 4 short bullet lines each starting with '• '):\\n• Busiest Period: exact peak month/quarter, expected figure, low-to-high range, and what it means for trucks/labor/budget.\\n• Slow Season: exact quietest month/quarter, expected figure, and what upkeep still needs cash.\\n• Main Cost Drivers (or Regional Pattern for PSA benchmark): top 1-2 spending areas with % share from `farm_context` and how they affect take-home earnings.\\n• Typical Margin: how close past estimates usually were using `typical_miss` in plain words (e.g., 'usually within about ±X per month').\\n(Part 3 — 1 to 2 closing sentences): Give one practical bottom-line takeaway on what to prioritize first, and remind the farmer that strong storms, drought, or mill price changes can still shift real outcomes.\",\n"
            ."  \"recommendations\": [\n"
            ."    {\"title\": \"Short Action Title (4-7 words)\", \"action_window\": \"Concise timing tag like 'Jan-Feb 2027' or 'Before March 2027'\", \"detail\": \"1-2 plain, practical sentences that cite a specific number or range from `computed_facts` and connect to `farm_context` (e.g. hauling capacity for the peak range, saving cash for lean months, lining up tapas-karga labor, or managing ratoon vs. replanting).\", \"priority\": \"high|medium|info\"}\n"
            ."  ]\n"
            ."}\n"
            ."Provide 3 to 4 DISTINCT recommendations covering different operational areas (e.g., peak hauling/budget prep, lean-season cash buffer, labor/fertilizer timing, and top cost or ratoon/replanting care) without repeating the same point.\n\n"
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
                    'temperature' => 0.25,
                    'responseMimeType' => 'application/json',
                ],
            ],
            'forecast advisory',
            fn (mixed $json): ?array => $this->parseAdvisoryJson($json)
        );

        if ($gemini === null || ! is_array($gemini['validated'] ?? null)) {
            return null;
        }

        return [
            'provider' => 'gemini',
            'model' => $gemini['model'],
            'latency_ms' => $gemini['latency_ms'],
            'summary' => $gemini['validated']['summary'],
            'recommendations' => $gemini['validated']['recommendations'],
        ];
    }

    /**
     * Parse and validate the structured JSON advisory response from Gemini.
     *
     * @return array{summary: string, recommendations: list<array{title: string, detail: string, priority: string, action_window?: string|null}>}|null
     */
    private function parseAdvisoryJson(mixed $json): ?array
    {
        $text = $this->extractNonThoughtText($json);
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

            $actionWindow = isset($item['action_window']) && is_string($item['action_window'])
                ? trim(mb_substr($item['action_window'], 0, 50))
                : null;

            $rec = [
                'title' => trim((string) $item['title']),
                'detail' => trim((string) $item['detail']),
                'priority' => $priority,
            ];

            if ($actionWindow !== null && $actionWindow !== '') {
                $rec['action_window'] = $actionWindow;
            }

            $recommendations[] = $rec;
        }

        if ($recommendations === []) {
            return null;
        }

        return [
            'summary' => trim((string) $parsed['summary']),
            'recommendations' => $recommendations,
        ];
    }

    /**
     * Pre-compute exact forecast totals, trend comparisons, peak/low labels, and typical error margins
     * in PHP so Gemini never performs mental arithmetic.
     *
     * @param  array<string, mixed>  $sarimaResult
     * @return array<string, mixed>
     */
    private function buildComputedFacts(array $sarimaResult, string $metric, string $frequency): array
    {
        $historical = $sarimaResult['historical_series'] ?? [];
        $forecast = $sarimaResult['forecast_series'] ?? [];
        $metrics = $sarimaResult['metrics'] ?? [];
        $isExpense = $metric === ForecastRun::METRIC_EXPENSES_PHP;
        $isQuarterly = $frequency === ForecastRun::FREQ_QUARTERLY;

        $fcCollection = collect($forecast);
        $histCollection = collect($historical);
        $horizonCount = $fcCollection->count();

        $projectedTotal = round((float) $fcCollection->sum('forecast'), 2);
        $projectedLowTotal = round((float) $fcCollection->sum('lower'), 2);
        $projectedHighTotal = round((float) $fcCollection->sum('upper'), 2);
        $projectedAvg = round((float) ($fcCollection->avg('forecast') ?? 0), 2);

        $recentSlice = $horizonCount > 0 ? $histCollection->slice(-$horizonCount) : collect();
        $recentAvg = round((float) ($recentSlice->avg('value') ?? 0), 2);

        $histByPeriod = [];
        foreach ($historical as $point) {
            $p = (string) ($point['period'] ?? '');
            if ($p !== '') {
                $histByPeriod[$p] = (float) ($point['value'] ?? 0);
            }
        }

        $priorYearValues = [];
        $canCompareSamePeriodsLastYear = $horizonCount > 0 && $horizonCount <= ($isQuarterly ? 4 : 12);
        if ($canCompareSamePeriodsLastYear) {
            foreach ($forecast as $point) {
                $prevPeriod = $this->previousYearPeriod((string) ($point['period'] ?? ''), $isQuarterly);
                if ($prevPeriod === null || ! array_key_exists($prevPeriod, $histByPeriod)) {
                    $canCompareSamePeriodsLastYear = false;
                    break;
                }
                $priorYearValues[] = $histByPeriod[$prevPeriod];
            }
        }

        if ($canCompareSamePeriodsLastYear) {
            $priorTotal = round(array_sum($priorYearValues), 2);
            $comparisonBasis = 'same_periods_last_year';
            $comparisonLabel = $isQuarterly ? 'same quarters last year' : 'same months last year';
        } else {
            $recentCount = $recentSlice->count();
            $priorTotal = $recentCount === $horizonCount
                ? round((float) $recentSlice->sum('value'), 2)
                : null;
            $comparisonBasis = 'immediately_preceding_periods';
            $unitWord = $isQuarterly
                ? ($recentCount === 1 ? 'quarter' : 'quarters')
                : ($recentCount === 1 ? 'month' : 'months');
            $comparisonLabel = "immediately preceding {$recentCount} {$unitWord}";
        }

        $changePct = null;
        if ($priorTotal !== null && $priorTotal > 0) {
            $changePct = round((($projectedTotal - $priorTotal) / $priorTotal) * 100, 1);
        } elseif ($comparisonBasis === 'immediately_preceding_periods' && $recentAvg > 0) {
            $changePct = round((($projectedAvg - $recentAvg) / $recentAvg) * 100, 1);
        }

        $trendLabel = match (true) {
            $changePct === null => 'not directly comparable',
            $changePct > 2.0 => 'higher',
            $changePct < -2.0 => 'lower',
            default => 'about the same',
        };

        /** @var array{period: string, forecast: float, lower: float, upper: float}|null $peak */
        $peak = $fcCollection->sortByDesc('forecast')->first();
        /** @var array{period: string, forecast: float, lower: float, upper: float}|null $trough */
        $trough = $fcCollection->sortBy('forecast')->first();

        $mae = isset($metrics['mae']) && is_numeric($metrics['mae']) ? (float) $metrics['mae'] : null;
        $typicalMiss = $mae !== null
            ? ($isExpense ? 'PHP '.number_format(round($mae), 0) : number_format(round($mae, 1), 1).' MT')
            : null;

        $peakLabel = $peak ? $this->formatHumanPeriod((string) $peak['period'], $isQuarterly) : null;
        $troughLabel = $trough ? $this->formatHumanPeriod((string) $trough['period'], $isQuarterly) : null;

        return [
            'horizon_periods' => $horizonCount,
            'period_unit' => $isQuarterly ? 'quarters' : 'months',
            'period_unit_singular' => $isQuarterly ? 'quarter' : 'month',
            'projected_total' => $projectedTotal,
            'projected_low_total' => $projectedLowTotal,
            'projected_high_total' => $projectedHighTotal,
            'prior_equivalent_total' => $priorTotal,
            'change_vs_prior_pct' => $changePct,
            'comparison_basis' => $comparisonBasis,
            'comparison_label' => $comparisonLabel,
            'trend_label' => $trendLabel,
            'peak_period_code' => $peak['period'] ?? null,
            'peak_period_label' => $peakLabel,
            'peak_value' => $peak ? round((float) $peak['forecast'], 2) : null,
            'peak_low' => $peak ? round((float) $peak['lower'], 2) : null,
            'peak_high' => $peak ? round((float) $peak['upper'], 2) : null,
            'before_peak_window' => $peakLabel ? "Before {$peakLabel}" : 'Upcoming Peak',
            'lowest_period_code' => $trough['period'] ?? null,
            'lowest_period_label' => $troughLabel,
            'lowest_value' => $trough ? round((float) $trough['forecast'], 2) : null,
            'typical_miss' => $typicalMiss,
            'error_pct' => $metrics['mape'] ?? null,
            'pct_metric_label' => (string) ($metrics['pct_metric_label'] ?? 'MAPE'),
            'accuracy_rating' => $metrics['accuracy_rating'] ?? 'Not Available',
        ];
    }

    private function previousYearPeriod(string $period, bool $isQuarterly): ?string
    {
        if ($isQuarterly && preg_match('/^(\d{4})-Q([1-4])$/', $period, $m)) {
            return ((int) $m[1] - 1).'-Q'.$m[2];
        }

        if (! $isQuarterly && preg_match('/^(\d{4})-(\d{2})$/', $period, $m)) {
            return ((int) $m[1] - 1).'-'.$m[2];
        }

        return null;
    }

    private function formatHumanPeriod(string $period, bool $isQuarterly): string
    {
        if ($isQuarterly && preg_match('/^(\d{4})-Q([1-4])$/', $period, $m)) {
            return "Q{$m[2]} {$m[1]}";
        }

        if (preg_match('/^(\d{4})-(\d{2})$/', $period, $m)) {
            return Carbon::createFromDate((int) $m[1], (int) $m[2], 1)->format('F Y');
        }

        return $period;
    }

    /**
     * Send a request to Google Gemini with automatic retry on transient overload (503/429)
     * and seamless fallback across configured backup Gemini models.
     *
     * @param  array<string, mixed>  $payload
     * @return array{model: string, json: mixed, validated: mixed, latency_ms: int}|null
     */
    private function sendGeminiRequest(string $apiKey, array $payload, string $contextLabel, ?callable $validator = null): ?array
    {
        $primary = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite'));
        $fallbacks = (array) config('services.gemini.fallback_models', ['gemini-3.1-flash-lite', 'gemini-flash-lite-latest']);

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
                        $json = $response->json();
                        $validated = $validator !== null ? $validator($json) : $json;

                        if ($validator === null || $validated !== null) {
                            return [
                                'model' => $model,
                                'json' => $json,
                                'validated' => $validated,
                                'latency_ms' => (int) round((microtime(true) - $start) * 1000),
                            ];
                        }

                        Log::warning("Gemini API returned unusable payload for CaneTrack {$contextLabel}.", [
                            'model' => $model,
                            'attempt' => $attempt,
                        ]);

                        // Try the next configured backup model on malformed/empty response
                        break;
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
        $chunks = [];
        if (is_array($parts)) {
            foreach ($parts as $part) {
                if (is_array($part) && empty($part['thought']) && ! empty($part['text'])) {
                    $chunks[] = (string) $part['text'];
                }
            }
        }

        return trim(implode('', $chunks));
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{provider: string, model: string, latency_ms: int, answer: string}
     */
    private function buildOfflineAnswer(ForecastRun $run, string $question, string $locale = 'en', array $context = []): array
    {
        $isExpense = $run->target_metric === ForecastRun::METRIC_EXPENSES_PHP;
        $isQuarterly = $run->frequency === ForecastRun::FREQ_QUARTERLY;
        $isHil = $locale === 'hil';
        $fmt = fn (float $v): string => $isExpense
            ? 'PHP '.number_format($v, 2)
            : number_format($v, 2).' MT';

        $fcCollection = collect($run->forecast_series ?? []);
        $peak = $run->peakForecastPeriod();
        /** @var array{period: string, forecast: float, lower: float, upper: float}|null $trough */
        $trough = $fcCollection->sortBy('forecast')->first();
        $metrics = $run->metrics ?? [];
        $pctLabel = (string) ($metrics['pct_metric_label'] ?? 'MAPE');
        $mape = $metrics['mape'] ?? null;
        $rating = (string) ($metrics['accuracy_rating'] ?? 'Not Available');
        $q = strtolower($question);
        $matchedPeriod = $this->findPeriodInQuestion(
            $question,
            $run->forecast_series ?? [],
            $run->historical_series ?? [],
            $isQuarterly
        );

        if (str_contains($q, 'detail') || str_contains($q, 'detalyado') || str_contains($q, 'expound') || str_contains($q, 'explain more') || str_contains($q, 'tell me more') || str_contains($q, 'elaborate')) {
            $peakLabel = $peak ? $this->formatHumanPeriod((string) $peak['period'], $isQuarterly) : 'the upcoming peak';
            $troughLabel = $trough ? $this->formatHumanPeriod((string) $trough['period'], $isQuarterly) : null;
            $lowTotal = round((float) $fcCollection->sum('lower'), 2);
            $highTotal = round((float) $fcCollection->sum('upper'), 2);
            $mae = isset($metrics['mae']) && is_numeric($metrics['mae']) ? $fmt((float) $metrics['mae']) : null;

            if ($isHil) {
                $lines = [
                    sprintf(
                        'Ari ang mas detalyado nga paathag para sa %s sa masunod nga %d ka %s:',
                        $run->source_label,
                        $run->horizon,
                        $isQuarterly ? 'kwarter' : 'bulan',
                    ),
                    sprintf('• Kabug-usan: Mga %s (sakop halin %s tubtob %s).', $fmt($run->projectedTotal()), $fmt($lowTotal), $fmt($highTotal)),
                    sprintf(
                        '• Pinakadako nga Tiyempo: %s nga mga %s (sakop: %s tubtob %s).',
                        $peakLabel,
                        $peak ? $fmt((float) $peak['forecast']) : $fmt(0),
                        $peak ? $fmt((float) $peak['lower']) : $fmt(0),
                        $peak ? $fmt((float) $peak['upper']) : $fmt(0),
                    ),
                ];
                if ($troughLabel && $troughLabel !== $peakLabel && $trough) {
                    $lines[] = sprintf('• Pinakahinay nga Tiyempo: %s nga mga %s — maayo nga may natigana nga pondo diri.', $troughLabel, $fmt((float) $trough['forecast']));
                }
                if ($mae) {
                    $lines[] = sprintf('• Katukma: Sa nagligad, masami nagalain lang sing mga ±%s kada %s (wala pa labot ang bagyo ukon tig-ilinit).', $mae, $isQuarterly ? 'kwarter' : 'bulan');
                }
                $lines[] = '• Praktikal nga Tikang: Magpa-reserve sing temprano sang trak kag tapas-karga antes ang peak kag magtigana sang pondo para sa hinay nga mga bulan.';
                $answer = implode("\n", $lines);
            } else {
                $lines = [
                    sprintf(
                        'Here is a closer look at your %s outlook for %s over the next %d %s:',
                        $isExpense ? 'farm spending' : 'harvest',
                        $run->source_label,
                        $run->horizon,
                        $isQuarterly ? 'quarters' : 'months',
                    ),
                    sprintf('• Overall Total: Around %s (expected range: %s to %s).', $fmt($run->projectedTotal()), $fmt($lowTotal), $fmt($highTotal)),
                    sprintf(
                        '• Busiest Period: %s at about %s (expected range: %s to %s).',
                        $peakLabel,
                        $peak ? $fmt((float) $peak['forecast']) : $fmt(0),
                        $peak ? $fmt((float) $peak['lower']) : $fmt(0),
                        $peak ? $fmt((float) $peak['upper']) : $fmt(0),
                    ),
                ];
                if ($troughLabel && $troughLabel !== $peakLabel && $trough) {
                    $lines[] = sprintf('• Slowest Period: %s at around %s — keep cash ready from peak months for maintenance.', $troughLabel, $fmt((float) $trough['forecast']));
                }
                if ($mae) {
                    $lines[] = sprintf('• Typical Margin: Past estimates were usually within about ±%s per %s (excluding sudden storms or price shifts).', $mae, $isQuarterly ? 'quarter' : 'month');
                }
                $lines[] = '• Next Steps: Book hauling trucks and tapas-karga labor ahead of the peak and set aside savings for quieter months.';
                $answer = implode("\n", $lines);
            }
        } elseif (preg_match('/\b(sarima|arima|mape|wape|mae|rmse|aic|confidence interval|95%\s*ci|evaluation\s+metrics?|metrics|backtest|statistical)\b/i', $question)) {
            $pctStr = $mape !== null ? number_format((float) $mape, 2).'%' : 'N/A';
            $wapeVal = isset($metrics['wape']) && $metrics['wape'] !== null ? number_format((float) $metrics['wape'], 2).'%' : null;
            $maeStr = isset($metrics['mae']) ? $fmt((float) $metrics['mae']) : 'N/A';
            $rmseStr = isset($metrics['rmse']) ? $fmt((float) $metrics['rmse']) : 'N/A';
            $aicStr = isset($metrics['aic']) && $metrics['aic'] !== null ? number_format((float) $metrics['aic'], 1) : null;
            $testCount = (int) ($metrics['test_periods'] ?? 0);

            if ($isHil) {
                $periodUnitHil = $isQuarterly ? 'kwarter' : 'bulan';
                $lines = [
                    "Ari ang teknikal nga sukdanan sang katukma para sa {$run->model_used} nga forecast (gin-testing sa ulihi nga {$testCount} ka aktwal nga {$periodUnitHil}):",
                    "• {$pctLabel} (Porsyento sang Kalainan): {$pctStr} — grado: {$rating} suno sa Lewis (1982) scale".($wapeVal && $pctLabel !== 'WAPE' ? " (WAPE: {$wapeVal})." : '.'),
                    "• MAE (Kasami nga Kalainan): ±{$maeStr} kada {$periodUnitHil}.",
                    "• RMSE (Silot sa Dalagku nga Kalainan): {$rmseStr} — gingamit sa backtesting sa pagpili sang pinakamaayo nga SARIMA order.",
                ];
                if ($aicStr !== null) {
                    $lines[] = "• AIC (Sukdanan sang Model Fit): {$aicStr}.";
                }
                $lines[] = '• 95% Confidence Interval: Amo ini ang Manubo tubtob Mataas nga sakop nga makita sa tsart kag lamesa (minimum 0).';
                $answer = implode("\n", $lines);
            } else {
                $lines = [
                    "Here are the statistical evaluation metrics for this {$run->model_used} forecast (backtested on the last {$testCount} actual ".($isQuarterly ? 'quarters' : 'months').'):',
                    "• {$pctLabel} (Percentage Error): {$pctStr} — rated {$rating} under the Lewis (1982) scale".($wapeVal && $pctLabel !== 'WAPE' ? " (WAPE: {$wapeVal})." : '.'),
                    "• MAE (Typical Unit Miss): ±{$maeStr} average error per ".($isQuarterly ? 'quarter' : 'month').'.',
                    "• RMSE (Large-Error Penalty): {$rmseStr} — used during backtesting to pick the best SARIMA order.",
                ];
                if ($aicStr !== null) {
                    $lines[] = "• AIC (Model Fit Reference): {$aicStr}.";
                }
                $lines[] = '• 95% Confidence Interval: The Low-to-High expected range shown in the chart and table (floored at 0).';
                $answer = implode("\n", $lines);
            }
        } elseif (str_contains($q, 'accura') || str_contains($q, 'error') || str_contains($q, 'katukma')) {
            $maeVal = isset($metrics['mae']) && is_numeric($metrics['mae']) ? $fmt((float) $metrics['mae']) : null;
            $pctStr = $mape !== null ? number_format((float) $mape, 1).'%' : 'N/A';
            $periodWord = $isQuarterly ? ($isHil ? 'kwarter' : 'quarter') : ($isHil ? 'bulan' : 'month');

            if ($isHil) {
                $lines = [
                    'Sa simple nga tinaga, ini nga bulubanta ginbase sa kon daw ano kalapit ang nagligad nga mga bulubanta sa matuod nga rekord:',
                    "• Grado sang Katukma: {$rating} (mga {$pctStr} lang ang kalainan sa nagligad nga mga rekord).",
                ];
                if ($maeVal) {
                    $lines[] = "• Kasami nga Kalainan: Mga ±{$maeVal} kada {$periodWord}.";
                }
                $lines[] = '• Praktikal nga Giya: Gamita ang manubo kag mataas nga sakop sa pagplano kag magtigana sang reserba kon mag-abot ang bagyo ukon tig-ilinit.';
                $answer = implode("\n", $lines);
            } else {
                $lines = [
                    'In simple words, this accuracy rating shows how closely past estimates matched real farm records:',
                    "• Overall Rating: {$rating} (past estimates were off by about {$pctStr} on average).",
                ];
                if ($maeVal) {
                    $lines[] = "• Typical Difference: Usually within about ±{$maeVal} per {$periodWord}.";
                }
                $lines[] = '• Practical Tip: Plan around the Low-to-High expected range and keep a small buffer for sudden weather or mill price changes.';
                $answer = implode("\n", $lines);
            }
        } elseif (str_contains($q, 'ratoon') || str_contains($q, 'replant') || str_contains($q, 'fallow') || str_contains($q, 'suli') || str_contains($q, 'tanom')) {
            $peakLabel = $peak ? $this->formatHumanPeriod((string) $peak['period'], $isQuarterly) : ($isHil ? 'palaabuton nga peak' : 'the upcoming peak');
            $peakVal = $peak ? $fmt((float) $peak['forecast']) : $fmt(0);
            $cropMixParts = [];
            foreach ((array) ($context['active_crop_mix'] ?? []) as $cropName => $count) {
                $cropMixParts[] = "{$count} {$cropName}";
            }
            $cropMixNote = $cropMixParts !== [] ? implode(', ', $cropMixParts) : null;

            if ($isHil) {
                $lines = [
                    "Para sa {$run->source_label} nga may ginabanta nga {$fmt($run->projectedTotal())} sa masunod nga {$run->horizon} ka ".($isQuarterly ? 'kwarter' : 'bulan').':',
                ];
                if ($cropMixNote !== null) {
                    $lines[] = "• Aktibo nga Pananom: Sa karon may ara ka sang {$cropMixNote}.";
                }
                $lines[] = "• Ipadayon ang Suli (Ratoon): Kon maayo pa ang tubo kag lapit sa {$peakLabel} peak ({$peakVal}), mas barato ang suli sangsa magtanom liwat.";
                $lines[] = '• Magtanom Liwat (Plant Cane): Kon naganubo na ang ani sang kada plot samtang nagataas ang gasto sa abono, mas maayo magplano sang bag-o nga tanom pagkatapos sang ani.';
                $lines[] = '• Maayo nga Tiyempo: Himua ang pag-abono kag paghilamon sa hinay nga mga bulan antes ang tig-alani.';
                $answer = implode("\n", $lines);
            } else {
                $lines = [
                    "With an expected total of {$fmt($run->projectedTotal())} for {$run->source_label} over the next {$run->horizon} ".($isQuarterly ? 'quarters' : 'months').':',
                ];
                if ($cropMixNote !== null) {
                    $lines[] = "• Current Active Mix: Your records currently show {$cropMixNote}.";
                }
                $lines[] = "• Keep Ratoon Cane: If a plot still produces close to the {$peakLabel} peak ({$peakVal}) with healthy stalks, maintaining ratoon saves replanting costs.";
                $lines[] = '• Plan Replanting: If a plot\'s yield keeps dropping while fertilizer and labor costs rise, schedule fresh Plant Cane after harvest.';
                $lines[] = '• Best Timing: Focus fertilizer and weeding during quieter off-season months before milling picks up.';
                $answer = implode("\n", $lines);
            }
        } elseif ($matchedPeriod !== null) {
            $pt = $matchedPeriod['point'];
            $periodLabel = $this->formatHumanPeriod((string) ($pt['period'] ?? ''), $isQuarterly);
            if ($matchedPeriod['type'] === 'forecast') {
                $fcVal = $fmt((float) ($pt['forecast'] ?? 0));
                $lowVal = $fmt((float) ($pt['lower'] ?? 0));
                $highVal = $fmt((float) ($pt['upper'] ?? 0));
                $answer = $isHil
                    ? implode("\n", [
                        "Ari ang bulubanta para sa {$periodLabel} sa {$run->source_label}:",
                        "• Ginalauman nga Kantidad: Mga {$fcVal}.",
                        "• Sakop sang Bulubanta: Halin {$lowVal} tubtob {$highVal}.",
                        '• Praktikal nga Tip: Magtigana sang hakot, trabahador, kag ekstra nga pondo suno sa mataas nga sakop.',
                    ])
                    : implode("\n", [
                        "Here is the projection for {$periodLabel} in {$run->source_label}:",
                        "• Expected Figure: Around {$fcVal}.",
                        "• Expected Range: Between {$lowVal} and {$highVal}.",
                        '• Planning Tip: Line up hauling trucks, tapas-karga labor, and cash buffer based on the upper end of that range.',
                    ]);
            } else {
                $histVal = $fmt((float) ($pt['value'] ?? 0));
                $answer = $isHil
                    ? implode("\n", [
                        "Ari ang narekord sa sistema para sa {$periodLabel} ({$run->source_label}):",
                        "• Matuod nga Rekord: {$histVal}.",
                        "• Para sa Masunod nga {$run->horizon} ka ".($isQuarterly ? 'Kwarter' : 'Bulan').": Ginabanta nga mga {$fmt($run->projectedTotal())} ang kabilugan.",
                    ])
                    : implode("\n", [
                        "Here is the recorded historical figure for {$periodLabel} in {$run->source_label}:",
                        "• Recorded Actual: {$histVal}.",
                        "• Upcoming Outlook: Projected total over the next {$run->horizon} ".($isQuarterly ? 'quarters' : 'months')." is about {$fmt($run->projectedTotal())}.",
                    ]);
            }
        } elseif (preg_match('/\b(expense|expenses|cost|costs|spend|spending|budget|fertilizer|labor|gasto|badyet|abono|sweldo)\b/i', $question) && ! empty($context['top_expense_categories'])) {
            $peakLabel = $peak ? $this->formatHumanPeriod((string) $peak['period'], $isQuarterly) : ($isHil ? 'palaabuton nga peak' : 'the upcoming peak');
            $peakVal = $peak ? $fmt((float) $peak['forecast']) : $fmt(0);
            $topLines = [];
            foreach (array_slice((array) $context['top_expense_categories'], 0, 3) as $cat) {
                $catLabel = (string) ($cat['label'] ?? 'Expense');
                $catPhp = 'PHP '.number_format((float) ($cat['total_php'] ?? 0), 2);
                $catPct = isset($cat['share_pct']) ? number_format((float) $cat['share_pct'], 1).'%' : '0%';
                $topLines[] = "{$catLabel}: {$catPhp} ({$catPct})";
            }
            $allTimeExp = 'PHP '.number_format((float) ($context['total_recorded_expenses_php'] ?? 0), 2);
            $recent12mExp = 'PHP '.number_format((float) ($context['recent_12m_expenses_php'] ?? 0), 2);

            if ($isHil) {
                $answer = implode("\n", [
                    "Ari ang imo aktwal nga rekord sang gasto kag giya sa badyet para sa {$run->source_label}:",
                    '• Pinakadako nga mga Gasto: '.implode('; ', $topLines).'.',
                    "• Kabilugan nga Rekord: {$recent12mExp} sa nagligad nga 12 ka bulan ({$allTimeExp} sa tanan nga rekord).",
                    "• Paghanda sa Peak ({$peakLabel}): Ginabanta nga {$peakVal} sa pinakadako nga tiyempo — magtigana sang pondo kag magbakal sing abono sing temprano.",
                ]);
            } else {
                $answer = implode("\n", [
                    "Here is your recorded spending breakdown and budget outlook for {$run->source_label}:",
                    '• Top Cost Drivers: '.implode('; ', $topLines).'.',
                    "• Recorded Totals: {$recent12mExp} over the last 12 months ({$allTimeExp} all-time cumulative).",
                    "• Peak Preparation ({$peakLabel}): Projected at {$peakVal} — set aside cash reserves ahead of peak bills and buy fertilizer before rush periods.",
                ]);
            }
        } elseif (preg_match('/\b(plot|plots|hectare|hectares|ektarya|area|variety|varieties|crop|crops|farms?|uma|highest.*yield|top.*plot)\b/i', $question)
            && (! empty($context['active_plots_count']) || ! empty($context['top_plots_by_harvest']) || ! empty($context['total_recorded_harvest_mt']))) {
            $plotsCount = (int) ($context['active_plots_count'] ?? 0);
            $areaHa = number_format((float) ($context['active_area_hectares'] ?? 0), 2);
            $totalHarvestMt = number_format((float) ($context['total_recorded_harvest_mt'] ?? 0), 2);
            $topPlots = array_slice((array) ($context['top_plots_by_harvest'] ?? []), 0, 3);
            $topPlotStrings = array_map(
                fn (array $p): string => "{$p['plot_name']} ({$p['plot_code']}): ".number_format((float) ($p['total_mt'] ?? 0), 2).' MT',
                $topPlots
            );
            $cropMixParts = [];
            foreach ((array) ($context['active_crop_mix'] ?? []) as $cropName => $count) {
                $cropMixParts[] = "{$count} {$cropName}";
            }

            if ($isHil) {
                $lines = [
                    "Ari ang aktwal nga detalye sang imo uma kag mga plot para sa {$run->source_label}:",
                    "• Aktibo nga mga Plot: {$plotsCount} ka plot nga may kabilugan nga {$areaHa} ektarya".($cropMixParts !== [] ? ' ('.implode(', ', $cropMixParts).').' : '.'),
                ];
                if ($topPlotStrings !== []) {
                    $lines[] = '• Pinakamataas mag-ani nga mga Plot: '.implode('; ', $topPlotStrings).". (Kabilugan nga narekord: {$totalHarvestMt} MT).";
                }
                $lines[] = "• Palaabuton nga Ani: Ginabanta nga mga {$fmt($run->projectedTotal())} sa masunod nga {$run->horizon} ka ".($isQuarterly ? 'kwarter' : 'bulan').'.';
                $answer = implode("\n", $lines);
            } else {
                $lines = [
                    "Here are the recorded farm and plot details in scope for {$run->source_label}:",
                    "• Active Plots & Area: {$plotsCount} active plot(s) covering {$areaHa} ha".($cropMixParts !== [] ? ' ('.implode(', ', $cropMixParts).').' : '.'),
                ];
                if ($topPlotStrings !== []) {
                    $lines[] = '• Top Plots by Recorded Harvest: '.implode('; ', $topPlotStrings).". (Total recorded harvest: {$totalHarvestMt} MT).";
                }
                $lines[] = "• Forecast Outlook: Projected total over the next {$run->horizon} ".($isQuarterly ? 'quarters' : 'months')." is about {$fmt($run->projectedTotal())}.";
                $answer = implode("\n", $lines);
            }
        } else {
            $peakLabel = $peak ? $this->formatHumanPeriod((string) $peak['period'], $isQuarterly) : ($isHil ? 'palaabuton nga peak' : 'the upcoming peak');
            if ($isHil) {
                $answer = implode("\n", [
                    "Para sa {$run->source_label}, ginabanta nga mga {$fmt($run->projectedTotal())} ang kabug-usan sa masunod nga {$run->horizon} ka ".($isQuarterly ? 'kwarter' : 'bulan').':',
                    sprintf('• Pinakadako nga Tiyempo: %s nga mga %s (sakop: %s tubtob %s).', $peakLabel, $peak ? $fmt((float) $peak['forecast']) : $fmt(0), $peak ? $fmt((float) $peak['lower']) : $fmt(0), $peak ? $fmt((float) $peak['upper']) : $fmt(0)),
                    '• Preparasyon: Magpa-reserve sing temprano sang trak, tapas-karga, kag reserba nga kwarta antes mag-abot ang peak.',
                ]);
            } else {
                $answer = implode("\n", [
                    "For {$run->source_label}, the expected total over the next {$run->horizon} ".($isQuarterly ? 'quarters' : 'months')." is about {$fmt($run->projectedTotal())}:",
                    sprintf('• Busiest Period: %s at around %s (expected range: %s to %s).', $peakLabel, $peak ? $fmt((float) $peak['forecast']) : $fmt(0), $peak ? $fmt((float) $peak['lower']) : $fmt(0), $peak ? $fmt((float) $peak['upper']) : $fmt(0)),
                    '• Preparation Tip: Book hauling trucks, line up tapas-karga crews, and set aside extra cash ahead of that busy period.',
                ]);
            }
        }

        return [
            'provider' => 'offline_fallback',
            'model' => 'canetrack-offline-advisor',
            'latency_ms' => 15,
            'answer' => $answer,
        ];
    }

    /**
     * Match a specific period mentioned in a user's question against forecast or historical series.
     *
     * @param  list<array<string, mixed>>  $forecastSeries
     * @param  list<array<string, mixed>>  $historicalSeries
     * @return array{type: 'forecast'|'historical', point: array<string, mixed>}|null
     */
    private function findPeriodInQuestion(string $question, array $forecastSeries, array $historicalSeries, bool $isQuarterly): ?array
    {
        $candidates = [];

        if ($isQuarterly) {
            if (preg_match('/\b(\d{4})-Q([1-4])\b/i', $question, $m)) {
                $candidates[] = $m[1].'-Q'.$m[2];
            }
            if (preg_match('/\bQ([1-4])\s+(\d{4})\b/i', $question, $m)) {
                $candidates[] = $m[2].'-Q'.$m[1];
            }
        } else {
            if (preg_match('/\b(\d{4})-(\d{2})\b/', $question, $m)) {
                $candidates[] = $m[1].'-'.$m[2];
            }

            $monthMap = [
                'january' => '01', 'jan' => '01',
                'february' => '02', 'feb' => '02',
                'march' => '03', 'mar' => '03',
                'april' => '04', 'apr' => '04',
                'may' => '05',
                'june' => '06', 'jun' => '06',
                'july' => '07', 'jul' => '07',
                'august' => '08', 'aug' => '08',
                'september' => '09', 'sept' => '09', 'sep' => '09',
                'october' => '10', 'oct' => '10',
                'november' => '11', 'nov' => '11',
                'december' => '12', 'dec' => '12',
            ];
            $monthPattern = implode('|', array_keys($monthMap));

            $bareMonthMap = array_diff_key($monthMap, ['may' => true]);
            $bareMonthPattern = implode('|', array_keys($bareMonthMap));

            if (preg_match('/\b('.$monthPattern.')\s+(\d{4})\b/i', $question, $m)) {
                $monthNum = $monthMap[strtolower($m[1])] ?? null;
                if ($monthNum !== null) {
                    $candidates[] = $m[2].'-'.$monthNum;
                }
            } elseif (
                preg_match('/\b('.$bareMonthPattern.')\b/i', $question, $m)
                || preg_match('/\b(?:for|in|during|month\s+of)\s+(may)\b/i', $question, $m)
            ) {
                $monthNum = $monthMap[strtolower($m[1])] ?? null;
                if ($monthNum !== null) {
                    foreach ($forecastSeries as $pt) {
                        $p = (string) ($pt['period'] ?? '');
                        if (str_ends_with($p, '-'.$monthNum)) {
                            return ['type' => 'forecast', 'point' => $pt];
                        }
                    }
                    foreach (array_reverse($historicalSeries) as $pt) {
                        $p = (string) ($pt['period'] ?? '');
                        if (str_ends_with($p, '-'.$monthNum)) {
                            return ['type' => 'historical', 'point' => $pt];
                        }
                    }
                }
            }
        }

        foreach ($candidates as $targetPeriod) {
            foreach ($forecastSeries as $pt) {
                if (($pt['period'] ?? null) === $targetPeriod) {
                    return ['type' => 'forecast', 'point' => $pt];
                }
            }
            foreach ($historicalSeries as $pt) {
                if (($pt['period'] ?? null) === $targetPeriod) {
                    return ['type' => 'historical', 'point' => $pt];
                }
            }
        }

        return null;
    }

    /**
     * Deterministic, layman-friendly agricultural advisor used when offline or when no API key is configured.
     *
     * @param  array<string, mixed>  $sarimaResult
     * @param  array<string, mixed>  $context
     * @return array{provider: string, model: string, latency_ms: int, summary: string, recommendations: list<array{title: string, detail: string, priority: string, action_window?: string|null}>}
     */
    private function buildOfflineFallback(
        array $sarimaResult,
        string $metric,
        string $frequency,
        string $sourceLabel,
        array $context,
        string $locale = 'en',
    ): array {
        $facts = $this->buildComputedFacts($sarimaResult, $metric, $frequency);
        $isExpense = $metric === ForecastRun::METRIC_EXPENSES_PHP;
        $isHil = $locale === 'hil';

        $fmt = fn (float $val): string => $isExpense
            ? 'PHP '.number_format($val, 0)
            : number_format($val, 1).' MT';

        $projectedTotal = (float) $facts['projected_total'];
        $horizonCount = (int) $facts['horizon_periods'];
        $periodUnit = (string) $facts['period_unit'];
        $periodUnitSingular = (string) $facts['period_unit_singular'];
        $changePct = $facts['change_vs_prior_pct'];

        $comparisonBasis = (string) ($facts['comparison_basis'] ?? 'immediately_preceding_periods');
        $comparisonLabel = (string) ($facts['comparison_label'] ?? 'prior period');
        $hilComparison = $comparisonBasis === 'same_periods_last_year'
            ? 'pareho nga mga '.($periodUnit === 'quarters' ? 'kwarter' : 'bulan').' sang nagligad nga tuig'
            : 'nagligad nga panahon';

        $trendPhrase = match (true) {
            $changePct === null => $isHil
                ? 'walay direkta nga porsyento sang pagbag-o kumparar sa '.$hilComparison
                : 'with no direct percentage comparison against the '.$comparisonLabel,
            $changePct > 2.0 => $isHil
                ? 'mga '.abs((float) $changePct).'% nga mas mataas sangsa '.$hilComparison
                : 'about '.abs((float) $changePct).'% higher than the '.$comparisonLabel,
            $changePct < -2.0 => $isHil
                ? 'mga '.abs((float) $changePct).'% nga mas manubo sangsa '.$hilComparison
                : 'about '.abs((float) $changePct).'% lower than the '.$comparisonLabel,
            default => $isHil ? 'halos pareho lang sa '.$hilComparison : 'about the same as the '.$comparisonLabel,
        };

        $peakLabel = $facts['peak_period_label'];
        $troughLabel = $facts['lowest_period_label'];
        $typicalMiss = $facts['typical_miss'];

        $summaryLines = [];
        $projectedLowTotal = (float) $facts['projected_low_total'];
        $projectedHighTotal = (float) $facts['projected_high_total'];

        $topCats = is_array($context['top_expense_categories'] ?? null) ? $context['top_expense_categories'] : [];
        $topCostLine = null;
        if ($topCats !== []) {
            $catParts = array_map(
                fn (array $c): string => $c['label'].($c['share_pct'] > 0 ? " ({$c['share_pct']}%)" : ''),
                array_slice($topCats, 0, 2)
            );
            $topCostLine = implode(' and ', $catParts);
        } elseif (! empty($context['top_expense_category'])) {
            $topCostLine = (string) $context['top_expense_category'];
        }

        $cropMixText = '';
        if (! empty($context['active_crop_mix']) && is_array($context['active_crop_mix'])) {
            $mixParts = [];
            foreach ($context['active_crop_mix'] as $cropName => $count) {
                $mixParts[] = "{$count} {$cropName}";
            }
            $cropMixText = implode(', ', $mixParts);
        }

        if ($isHil) {
            $metricWord = $isExpense ? 'kabilugan nga gasto' : 'kabilugan nga ani';
            $unitHil = $periodUnit === 'quarters' ? 'ka kwarter' : 'ka bulan';
            $unitHilSing = $periodUnitSingular === 'quarter' ? 'kwarter' : 'bulan';
            $areaHil = ! empty($context['active_area_hectares'])
                ? ' sa '.number_format((float) $context['active_area_hectares'], 2).' ka ektarya nga aktibo nga uma'
                : '';

            $summaryLines[] = "Sa masunod nga {$horizonCount} {$unitHil} para sa {$sourceLabel}{$areaHil}, ginabanta nga mga {$fmt($projectedTotal)} ang {$metricWord} (kabug-usan nga sakop: {$fmt($projectedLowTotal)} tubtob {$fmt($projectedHighTotal)})—{$trendPhrase}."
                .($cropMixText !== '' ? " Lakip diri ang imo aktibo nga pananom ({$cropMixText})." : ' Ini nga bulubanta ginabase sa tinuig nga padron sang ani kag gasto sa Negros Occidental.');

            $bullets = [];
            if ($peakLabel !== null && $facts['peak_value'] !== null) {
                $bullets[] = "• Pinakadako nga Tiyempo: {$peakLabel} nga mga {$fmt((float) $facts['peak_value'])} (sakop: {$fmt((float) $facts['peak_low'])} tubtob {$fmt((float) $facts['peak_high'])}) — maghanda sing temprano para sa hakot kag trabahador.";
            }
            if ($troughLabel !== null && $troughLabel !== $peakLabel && $facts['lowest_value'] !== null) {
                $bullets[] = "• Hinay nga Tiyempo: {$troughLabel} nga mga {$fmt((float) $facts['lowest_value'])} — kinahanglan gihapon sang pondo para sa paghilamon kag pag-atipan sang suli.";
            }
            if ($topCostLine !== null) {
                $bullets[] = "• Pinakadako nga Gasto: Ang {$topCostLine} amo ang nagakaon sang pinakadako nga bahin sang imo badyet.";
            }
            if ($typicalMiss !== null) {
                $bullets[] = "• Katukma sang Bulubanta: Sa nagligad nga mga panahon, masami nagalain lang sing mga ±{$typicalMiss} kada {$unitHilSing} ang bulubanta.";
            }

            if ($bullets !== []) {
                $summaryLines[] = implode("\n", $bullets);
            }

            $summaryLines[] = 'Bilang giya, unaha ang pagpareserba sang trak, trabahador, kag reserba nga pondo antes mag-abot ang peak. Dumduma lang nga ang mabaskog nga bagyo, tig-ilinit, ukon pagbag-o sang presyo sa sentral makapabag-o gihapon sang matuod nga resulta.';
        } else {
            $areaNote = ! empty($context['active_area_hectares'])
                ? ' across '.number_format((float) $context['active_area_hectares'], 2).' ha of active plots'
                : '';
            $metricAction = $isExpense ? 'total farm spending is expected to reach' : 'expected total harvest is';

            $summaryLines[] = "Over the next {$horizonCount} {$periodUnit} for {$sourceLabel}{$areaNote}, {$metricAction} about {$fmt($projectedTotal)} (overall range: {$fmt($projectedLowTotal)} to {$fmt($projectedHighTotal)})—{$trendPhrase}."
                .($cropMixText !== '' ? " This reflects your active crop mix ({$cropMixText}) and Negros Occidental's yearly seasonal rhythm." : ' This follows the repeating seasonal milling pattern recorded in past seasons.');

            $bullets = [];
            if ($peakLabel !== null && $facts['peak_value'] !== null) {
                $peakImpact = $isExpense
                    ? 'make sure cash reserves are ready before bills stack up.'
                    : 'line up hauling trucks and harvest crews early to avoid delays.';
                $bullets[] = "• Busiest Period: {$peakLabel} at around {$fmt((float) $facts['peak_value'])} (expected range: {$fmt((float) $facts['peak_low'])} to {$fmt((float) $facts['peak_high'])}) — {$peakImpact}";
            }
            if ($troughLabel !== null && $troughLabel !== $peakLabel && $facts['lowest_value'] !== null) {
                $slowImpact = $isExpense
                    ? 'a good window to buy supplies early before busy-season prices rise.'
                    : 'set aside savings from peak months to cover weeding, fertilizer, and plot upkeep.';
                $bullets[] = "• Slow Season: {$troughLabel} drops to around {$fmt((float) $facts['lowest_value'])} — {$slowImpact}";
            }
            if ($topCostLine !== null) {
                $bullets[] = "• Main Cost Drivers: {$topCostLine} account for the biggest share of your recorded farm expenses and directly shape your take-home earnings.";
            }
            if ($typicalMiss !== null) {
                $bullets[] = "• Typical Margin: Based on past seasons, estimates have usually been within about ±{$typicalMiss} per {$periodUnitSingular}.";
            }

            if ($bullets !== []) {
                $summaryLines[] = implode("\n", $bullets);
            }

            $summaryLines[] = 'Bottom line: prioritize early preparation ahead of the peak period while holding a cash cushion for quieter months. Keep in mind that sudden storms, drought, or changes in sugar mill prices can still shift actual results.';
        }

        $summary = implode("\n\n", $summaryLines);
        $recommendations = [];

        if ($peakLabel !== null && $facts['peak_value'] !== null) {
            $recommendations[] = $isExpense
                ? [
                    'title' => $isHil ? "Magtigana sang Pondo Antes ang {$peakLabel}" : "Set Aside Extra Cash Before {$peakLabel}",
                    'action_window' => $isHil ? "Antes ang {$peakLabel}" : "Before {$peakLabel}",
                    'detail' => $isHil
                        ? "Ginabanta nga magataas ang gasto sa {$peakLabel} tubtob {$fmt((float) $facts['peak_low'])}–{$fmt((float) $facts['peak_high'])}. Magtigana na sing daan para sa sweldo sang trabahador, hakot, kag abono."
                        : "Spending is expected to peak in {$peakLabel} between {$fmt((float) $facts['peak_low'])} and {$fmt((float) $facts['peak_high'])}. Set aside cash early so labor, hauling, and fertilizer bills stay covered.",
                    'priority' => 'high',
                ]
                : [
                    'title' => $isHil ? 'Magpa-reserve sang Trak kag Tapas-Karga' : 'Book Hauling & Harvest Crew Early',
                    'action_window' => $isHil ? "Antes ang {$peakLabel}" : "Before {$peakLabel}",
                    'detail' => $isHil
                        ? "Pinakadako ang ani sa {$peakLabel} nga mga {$fmt((float) $facts['peak_low'])} tubtob {$fmt((float) $facts['peak_high'])}. Magpareserba na sang trak kag manugtapas sing temprano agud malikawan ang pagdulog sa sentral."
                        : "Harvest peaks in {$peakLabel} with an expected range of {$fmt((float) $facts['peak_low'])} to {$fmt((float) $facts['peak_high'])}. Book trucks and tapas-karga crews early to avoid delays and higher rush rates.",
                    'priority' => 'high',
                ];
        }

        if ($troughLabel !== null && $peakLabel !== null && $troughLabel !== $peakLabel && $facts['lowest_value'] !== null) {
            $recommendations[] = $isExpense
                ? [
                    'title' => $isHil ? 'Magbakal sing Tingob sa Hinay nga Bulan' : 'Buy Farm Supplies Early During Slow Period',
                    'action_window' => $troughLabel,
                    'detail' => $isHil
                        ? "Mas manubo ang gasto sa {$troughLabel} ({$fmt((float) $facts['lowest_value'])}). Gamita ini nga tiyempo sa pagpakigsugot sa kooperatiba para sa mas barato nga abono."
                        : "Spending dips to around {$fmt((float) $facts['lowest_value'])} in {$troughLabel}. Use this quieter window to buy fertilizer and supplies in bulk before busy-season prices climb.",
                    'priority' => 'medium',
                ]
                : [
                    'title' => $isHil ? 'Magtigana para sa Hinay nga Tiyempo' : 'Plan Cash Buffer & Ratoon Care for Slow Season',
                    'action_window' => $troughLabel,
                    'detail' => $isHil
                        ? "Manubo ang ani sa {$troughLabel} ({$fmt((float) $facts['lowest_value'])}). Magtigana sang pondo halin sa peak months para sa paghilamon, pag-abono, kag pag-atipan sang suli."
                        : "Harvest slows to around {$fmt((float) $facts['lowest_value'])} in {$troughLabel}. Save cash from peak months to cover weeding, off-barring, and fertilizer for ratoon plots during this quiet stretch.",
                    'priority' => 'medium',
                ];
        }

        if (! empty($context['top_expense_category'])) {
            $topShare = $context['top_expense_categories'][0]['share_pct'] ?? null;
            $shareText = $topShare !== null ? " ({$topShare}%)" : '';
            $recommendations[] = [
                'title' => $isHil ? "Bantayan ang Gasto sa {$context['top_expense_category']}" : "Control Top Cost: {$context['top_expense_category']}",
                'action_window' => $isHil ? 'Ini nga Season' : 'Ongoing Season',
                'detail' => $isHil
                    ? "Ang {$context['top_expense_category']}{$shareText} ang pinakadako mo nga gasto. Bantayi ang kada resibo kag ikumparar sa ani agud maprotektahan ang imo ganansya."
                    : "{$context['top_expense_category']}{$shareText} takes up the biggest share of your farm spending. Compare rates early and track receipts per plot to protect your take-home earnings.",
                'priority' => 'medium',
            ];
        }

        $isFallback = (bool) ($sarimaResult['is_fallback'] ?? false);
        $recommendations[] = [
            'title' => $isFallback
                ? ($isHil ? 'Padayuna ang Paglista Kada Bulan' : 'Keep Logging Monthly Records')
                : ($isHil ? 'I-update ang Lista Pagkatapos sang Ani' : 'Log Harvest Tickets Promptly Each Month'),
            'action_window' => $isHil ? 'Kada Bulan' : 'Monthly',
            'detail' => $isFallback
                ? ($isHil
                    ? 'Kon makalab-ot na sa 24 ka bulan (ukon 8 ka kwarter) ang imo rekord sa CaneTrack, mas mangin sibu pa gid ang bulubanta kada tuig.'
                    : 'Recording at least 24 months (or 8 quarters) of farm data in CaneTrack unlocks full year-over-year seasonal accuracy.')
                : ($isHil
                    ? 'Ilista dayon ang kada timbang sang tubo kag gasto sa CaneTrack agud mag-adjust dayon ang bulubanta kon magbag-o ang ani.'
                    : 'Enter weighbridge harvest tickets and expenses right after each delivery so CaneTrack refreshes your outlook automatically.'),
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
