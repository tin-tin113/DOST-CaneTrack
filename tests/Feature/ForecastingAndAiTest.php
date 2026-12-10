<?php

namespace Tests\Feature;

use App\Models\AgriculturalInput;
use App\Models\AuditLog;
use App\Models\CroppingCycle;
use App\Models\Farm;
use App\Models\FarmPlot;
use App\Models\ForecastRun;
use App\Models\ForecastRunMessage;
use App\Models\HarvestRecord;
use App\Models\ProductionExpense;
use App\Models\PsaSugarcaneBenchmark;
use App\Models\User;
use App\Services\ProductionMetricsService;
use App\Services\SarimaForecastService;
use Carbon\Carbon;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\HistoricalForecastSeeder;
use Database\Seeders\PsaBenchmarkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ForecastingAndAiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Keep tests deterministic and avoid consuming live Gemini API quota unless mocked
        config()->set('services.gemini.api_key', '');
    }

    public function test_authenticated_user_can_view_forecasts_page(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('forecasts.index'))
            ->assertOk()
            ->assertSee('SARIMA Forecasting & AI Insights')
            ->assertDontSee('Upload External CSV');
    }

    public function test_full_seasonal_sarima_and_offline_ai_forecast_runs_on_historical_database_data(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(HistoricalForecastSeeder::class);

        $admin = User::query()->where('role', User::ROLE_ADMIN)->firstOrFail();

        $response = $this->actingAs($admin)->post(route('forecasts.store'), [
            'target_metric' => ForecastRun::METRIC_HARVEST_MT,
            'frequency' => ForecastRun::FREQ_MONTHLY,
            'horizon' => 6,
        ]);

        $run = ForecastRun::query()->latest('id')->first();
        $this->assertNotNull($run);

        $response->assertRedirect(route('forecasts.show', $run));

        $this->assertSame(ForecastRun::SOURCE_DATABASE, $run->data_source);
        $this->assertStringStartsWith('SARIMA(', $run->model_used);
        $this->assertFalse($run->is_fallback);
        $this->assertGreaterThanOrEqual(36, $run->historical_count);
        $this->assertCount(6, $run->forecast_series);
        $this->assertSame('offline_fallback', $run->ai_provider);
        $this->assertNotEmpty($run->ai_summary);
        $this->assertNotEmpty($run->ai_recommendations);
        $this->assertArrayHasKey('mae', $run->metrics);
        $this->assertArrayHasKey('rmse', $run->metrics);
        $this->assertArrayHasKey('mape', $run->metrics);

        $this->actingAs($admin)
            ->get(route('forecasts.show', $run))
            ->assertOk()
            ->assertSee($run->model_used)
            ->assertSee('AI Decision Support');
    }

    public function test_quarterly_expense_forecast_uses_gemini_ai_when_api_key_is_configured(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(HistoricalForecastSeeder::class);

        config()->set('services.gemini.api_key', 'test-free-tier-key');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'summary' => 'Quarterly production expenses peak during Q1 hauling and Q2 land preparation.',
                                        'recommendations' => [
                                            [
                                                'title' => 'Reserve Q1 Working Capital Early',
                                                'detail' => 'Prepare budget for peak Q1 hauling and tapas-karga labor costs.',
                                                'priority' => 'high',
                                            ],
                                            [
                                                'title' => 'Bulk-Purchase Fertilizer Off-Peak',
                                                'detail' => 'Order fertilizers ahead of planting to reduce per-hectare costs.',
                                                'priority' => 'medium',
                                            ],
                                        ],
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $admin = User::query()->where('role', User::ROLE_ADMIN)->firstOrFail();

        $response = $this->actingAs($admin)->post(route('forecasts.store'), [
            'target_metric' => ForecastRun::METRIC_EXPENSES_PHP,
            'frequency' => ForecastRun::FREQ_QUARTERLY,
            'horizon' => 4,
        ]);

        $run = ForecastRun::query()->latest('id')->first();
        $this->assertNotNull($run);

        $response->assertRedirect(route('forecasts.show', $run));

        $this->assertSame(ForecastRun::SOURCE_DATABASE, $run->data_source);
        $this->assertSame('gemini', $run->ai_provider);
        $this->assertStringContainsString('peak during Q1 hauling', (string) $run->ai_summary);
        $this->assertCount(2, $run->ai_recommendations);
        $this->assertCount(4, $run->forecast_series);
    }

    public function test_short_database_history_falls_back_gracefully_and_allows_deletion(): void
    {
        // DemoDataSeeder alone has < 24 months of history -> triggers graceful fallback
        $this->seed(DemoDataSeeder::class);

        $admin = User::query()->where('role', User::ROLE_ADMIN)->firstOrFail();

        $this->actingAs($admin)
            ->post(route('forecasts.store'), [
                'target_metric' => ForecastRun::METRIC_HARVEST_MT,
                'frequency' => ForecastRun::FREQ_MONTHLY,
                'horizon' => 3,
            ])
            ->assertRedirect();

        $run = ForecastRun::query()->latest('id')->firstOrFail();
        $this->assertTrue($run->is_fallback);
        $this->assertNotEmpty($run->model_notice);
        $this->assertCount(3, $run->forecast_series);

        $this->actingAs($admin)
            ->delete(route('forecasts.destroy', $run))
            ->assertRedirect(route('forecasts.index'));

        $this->assertDatabaseMissing('forecast_runs', ['id' => $run->id]);
    }

    public function test_official_psa_openstat_benchmark_dataset_runs_full_seasonal_quarterly_sarima(): void
    {
        $this->seed(PsaBenchmarkSeeder::class);

        $recordkeeper = User::factory()->create([
            'role' => User::ROLE_RECORDKEEPER,
            'is_active' => true,
        ]);

        $response = $this->actingAs($recordkeeper)->post(route('forecasts.store'), [
            'scope' => PsaSugarcaneBenchmark::DATASET_REGION_VI,
            'target_metric' => ForecastRun::METRIC_HARVEST_MT,
            'frequency' => ForecastRun::FREQ_QUARTERLY,
            'horizon' => 4,
        ]);

        $run = ForecastRun::query()->latest('id')->first();
        $this->assertNotNull($run);

        $response->assertRedirect(route('forecasts.show', $run));

        $this->assertSame(ForecastRun::SOURCE_PSA_BENCHMARK, $run->data_source);
        $this->assertSame(ForecastRun::FREQ_QUARTERLY, $run->frequency);
        $this->assertSame(36, $run->historical_count);
        $this->assertFalse($run->is_fallback);
        $this->assertStringStartsWith('SARIMA(', $run->model_used);
        $this->assertCount(4, $run->forecast_series);

        $this->actingAs($recordkeeper)
            ->get(route('forecasts.show', $run))
            ->assertOk()
            ->assertSee('Official PSA OpenSTAT Data')
            ->assertSee('Region VI (Western Visayas)');

        // Recordkeepers cannot delete saved forecast runs (Admin-only)
        $this->actingAs($recordkeeper)
            ->delete(route('forecasts.destroy', $run))
            ->assertForbidden();

        $this->assertDatabaseHas('forecast_runs', ['id' => $run->id]);
    }

    public function test_user_can_regenerate_ai_insights_and_ask_forecast_questions_via_json(): void
    {
        $this->seed(PsaBenchmarkSeeder::class);

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post(route('forecasts.store'), [
            'scope' => PsaSugarcaneBenchmark::DATASET_REGION_VI,
            'target_metric' => ForecastRun::METRIC_HARVEST_MT,
            'frequency' => ForecastRun::FREQ_QUARTERLY,
            'horizon' => 4,
        ]);

        $run = ForecastRun::query()->latest('id')->firstOrFail();

        config()->set('services.gemini.api_key', 'test-live-key');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [[
                            'text' => json_encode([
                                'summary' => 'Freshly regenerated Gemini summary for Western Visayas quarterly sugarcane.',
                                'recommendations' => [[
                                    'title' => 'Coordinate Milling Schedule',
                                    'detail' => 'Plan cane truck dispatch ahead of peak Q1 harvest.',
                                    'priority' => 'high',
                                ]],
                            ]),
                        ]]],
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [[
                            'text' => 'Based on this SARIMA forecast, prepare hauling trucks and harvest labor ahead of the Q1 peak.',
                        ]]],
                    ]],
                ], 200),
        ]);

        $this->actingAs($admin)
            ->postJson(route('forecasts.regenerate-ai', $run))
            ->assertOk()
            ->assertJsonPath('provider', 'gemini')
            ->assertJsonPath('summary', 'Freshly regenerated Gemini summary for Western Visayas quarterly sugarcane.');

        $this->actingAs($admin)
            ->postJson(route('forecasts.ask-ai', $run), [
                'question' => 'How should we prepare for the peak period?',
            ])
            ->assertOk()
            ->assertJsonPath('provider', 'gemini')
            ->assertJsonFragment([
                'answer' => 'Based on this SARIMA forecast, prepare hauling trucks and harvest labor ahead of the Q1 peak.',
            ]);
    }

    public function test_adding_new_harvest_record_triggers_auto_update_with_reason_and_impact_summary(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(HistoricalForecastSeeder::class);

        $admin = User::query()->where('role', User::ROLE_ADMIN)->firstOrFail();

        // Generate initial run
        $this->actingAs($admin)->post(route('forecasts.store'), [
            'target_metric' => ForecastRun::METRIC_HARVEST_MT,
            'frequency' => ForecastRun::FREQ_MONTHLY,
            'horizon' => 6,
        ]);

        $initialRun = ForecastRun::query()->latest('id')->firstOrFail();
        // Backdate previous run slightly so the newly created harvest record is strictly newer
        $initialRun->forceFill(['created_at' => now()->subMinutes(5)])->saveQuietly();

        $plot = FarmPlot::query()->firstOrFail();
        $cycle = CroppingCycle::query()->firstOrFail();

        HarvestRecord::query()->create([
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'recorded_by' => $admin->id,
            'harvest_date' => '2026-11-28',
            'quantity' => 150.000,
            'unit' => HarvestRecord::UNIT_TONS,
            'remarks' => 'Defense live demo harvest addition',
        ]);

        $this->actingAs($admin)
            ->get(route('forecasts.index'))
            ->assertOk()
            ->assertSee('Forecast Automatically Updated')
            ->assertSee('Reason / Trigger:')
            ->assertSee('150.00 MT')
            ->assertSee('Forecast Impact:');

        $this->assertSame(2, ForecastRun::query()->count());
    }

    public function test_user_can_export_forecast_run_csv_and_sees_upgraded_ui_elements(): void
    {
        $this->seed(PsaBenchmarkSeeder::class);

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post(route('forecasts.store'), [
            'scope' => PsaSugarcaneBenchmark::DATASET_REGION_VI,
            'target_metric' => ForecastRun::METRIC_HARVEST_MT,
            'frequency' => ForecastRun::FREQ_QUARTERLY,
            'horizon' => 4,
        ]);

        $run = ForecastRun::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('forecasts.show', $run))
            ->assertOk()
            ->assertSee('Export CSV')
            ->assertSee('WAPE:')
            ->assertSee('Lower % error is better')
            ->assertSee('Peak')
            ->assertSee('Year-over-Year Seasonal Pattern')
            ->assertSee('seasonalPatternChart')
            ->assertSee('triggerAskAiForPeriod')
            ->assertSee('Click to ask AI about this period.');

        $csvResponse = $this->actingAs($admin)
            ->get(route('forecasts.csv', $run))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $csvResponse->streamedContent();
        $this->assertStringContainsString('Record Type', $content);
        $this->assertStringContainsString('Historical Actual', $content);
        $this->assertStringContainsString('SARIMA Forecast', $content);
        $this->assertStringContainsString($run->model_used, $content);

        // Print-friendly Forecast Report
        $this->actingAs($admin)
            ->get(route('forecasts.print', $run))
            ->assertOk()
            ->assertSee('SARIMA Forecast & AI Advisory Report')
            ->assertSee($run->model_used)
            ->assertSee('Print / Save PDF');

        // Verify creation and deletion of ForecastRun are recorded in Audit Logs
        $this->assertDatabaseHas('audit_logs', [
            'event' => AuditLog::EVENT_CREATED,
            'auditable_type' => ForecastRun::class,
            'auditable_id' => $run->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('forecasts.destroy', $run))
            ->assertRedirect(route('forecasts.index'));

        $this->assertDatabaseHas('audit_logs', [
            'event' => AuditLog::EVENT_DELETED,
            'auditable_type' => ForecastRun::class,
            'auditable_id' => $run->id,
        ]);
    }

    public function test_gemini_automatically_falls_back_to_backup_model_on_503_overload(): void
    {
        $this->seed(PsaBenchmarkSeeder::class);

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        config()->set('services.gemini.api_key', 'test-resilience-key');
        config()->set('services.gemini.model', 'gemini-3.5-flash-lite');
        config()->set('services.gemini.fallback_models', ['gemini-2.5-flash-lite', 'gemini-2.5-flash']);

        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response(
                ['error' => ['code' => 503, 'message' => 'Model overloaded']],
                503
            ),
            'generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-lite:generateContent' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'summary' => 'Recovered seamlessly using backup Gemini model for Western Visayas.',
                            'recommendations' => [[
                                'title' => 'Book Hauling Early',
                                'detail' => 'Reserve cane trucks ahead of the projected Q4 peak.',
                                'priority' => 'high',
                            ]],
                        ]),
                    ]]],
                ]],
            ], 200),
        ]);

        $this->actingAs($admin)->post(route('forecasts.store'), [
            'scope' => PsaSugarcaneBenchmark::DATASET_REGION_VI,
            'target_metric' => ForecastRun::METRIC_HARVEST_MT,
            'frequency' => ForecastRun::FREQ_QUARTERLY,
            'horizon' => 4,
        ])->assertRedirect();

        $run = ForecastRun::query()->latest('id')->firstOrFail();
        $this->assertSame('gemini', $run->ai_provider);
        $this->assertSame('gemini-2.5-flash-lite', $run->ai_model);
        $this->assertStringContainsString('Recovered seamlessly', (string) $run->ai_summary);
    }

    public function test_deleting_harvest_record_triggers_auto_refresh_with_deleted_reason(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(HistoricalForecastSeeder::class);

        $admin = User::query()->where('role', User::ROLE_ADMIN)->firstOrFail();

        $plot = FarmPlot::query()->firstOrFail();
        $cycle = CroppingCycle::query()->where('status', CroppingCycle::STATUS_ACTIVE)->firstOrFail();

        $record = HarvestRecord::query()->create([
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'recorded_by' => $admin->id,
            'harvest_date' => '2026-11-25',
            'quantity' => 120.000,
            'unit' => HarvestRecord::UNIT_TONS,
            'remarks' => 'Temporary record to delete',
        ]);

        // Generate run including the temporary harvest record
        $this->actingAs($admin)->post(route('forecasts.store'), [
            'target_metric' => ForecastRun::METRIC_HARVEST_MT,
            'frequency' => ForecastRun::FREQ_MONTHLY,
            'horizon' => 6,
        ]);

        // Advance test clock so only the subsequent deletion is newer than Run #1
        $this->travel(5)->minutes();

        // Delete the harvest record — auto-refresh must detect the deletion
        $record->delete();

        $this->actingAs($admin)
            ->get(route('forecasts.index'))
            ->assertOk()
            ->assertSee('Forecast Automatically Updated')
            ->assertSee('deleted')
            ->assertSee('[Deleted]')
            ->assertSee('120.00 MT');

        $this->assertSame(2, ForecastRun::query()->count());
    }

    public function test_auto_refresh_respects_farm_scope_and_ignores_linked_expenses(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(HistoricalForecastSeeder::class);

        $admin = User::query()->where('role', User::ROLE_ADMIN)->firstOrFail();
        $farms = Farm::query()->orderBy('id')->take(2)->get();
        $farmA = $farms[0];
        $farmB = $farms[1];

        // Generate a harvest forecast scoped strictly to Farm A
        $this->actingAs($admin)->post(route('forecasts.store'), [
            'scope' => (string) $farmA->id,
            'target_metric' => ForecastRun::METRIC_HARVEST_MT,
            'frequency' => ForecastRun::FREQ_MONTHLY,
            'horizon' => 6,
        ]);

        $this->travel(5)->minutes();

        // Add a harvest to Farm B (unrelated farm) — must NOT trigger auto-refresh for Farm A
        $plotB = $farmB->plots()->firstOrFail();
        $cycleB = CroppingCycle::factory()->create([
            'farm_plot_id' => $plotB->id,
            'planting_date' => '2026-01-01',
            'status' => CroppingCycle::STATUS_ACTIVE,
        ]);

        HarvestRecord::query()->create([
            'farm_plot_id' => $plotB->id,
            'cropping_cycle_id' => $cycleB->id,
            'recorded_by' => $admin->id,
            'harvest_date' => '2026-11-20',
            'quantity' => 80.000,
            'unit' => HarvestRecord::UNIT_TONS,
        ]);

        $this->actingAs($admin)
            ->get(route('forecasts.index'))
            ->assertOk()
            ->assertDontSee('Forecast Automatically Updated');

        $this->assertSame(1, ForecastRun::query()->count());

        // Generate an expense forecast for Farm A
        $this->actingAs($admin)->post(route('forecasts.store'), [
            'scope' => (string) $farmA->id,
            'target_metric' => ForecastRun::METRIC_EXPENSES_PHP,
            'frequency' => ForecastRun::FREQ_MONTHLY,
            'horizon' => 6,
        ]);

        $this->travel(5)->minutes();

        // Add a LINKED expense receipt on Farm A — excluded from SARIMA, so must NOT trigger auto-refresh
        $plotA = $farmA->plots()->firstOrFail();
        $existingInput = AgriculturalInput::query()->where('farm_plot_id', $plotA->id)->firstOrFail();

        ProductionExpense::query()->create([
            'farm_plot_id' => $plotA->id,
            'cropping_cycle_id' => $existingInput->cropping_cycle_id,
            'agricultural_input_id' => $existingInput->id,
            'recorded_by' => $admin->id,
            'category' => ProductionExpense::CATEGORY_FERTILIZER,
            'description' => 'Linked receipt ignored by SARIMA',
            'amount' => $existingInput->total_cost,
            'expense_date' => '2026-11-15',
        ]);

        $this->actingAs($admin)
            ->get(route('forecasts.index'))
            ->assertOk()
            ->assertDontSee('Forecast Automatically Updated');

        $this->assertSame(2, ForecastRun::query()->count());
    }

    public function test_single_farm_forecast_passes_farm_scoped_expense_context_to_ai_and_anchors_series(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(HistoricalForecastSeeder::class);

        $admin = User::query()->where('role', User::ROLE_ADMIN)->firstOrFail();
        $farmA = Farm::query()->orderBy('id')->firstOrFail();

        /** @var ProductionMetricsService $metrics */
        $metrics = app(ProductionMetricsService::class);
        $farmAExpenses = $metrics->getExpenseSummary($admin, ['farm_id' => $farmA->id])['total_recorded_expenses'];
        $allFarmsExpenses = $metrics->getExpenseSummary($admin)['total_recorded_expenses'];
        $this->assertNotSame($farmAExpenses, $allFarmsExpenses);

        config()->set('services.gemini.api_key', 'test-scoped-context-key');

        $capturedPrompt = '';
        Http::fake([
            'generativelanguage.googleapis.com/*' => function (Request $request) use (&$capturedPrompt) {
                $capturedPrompt = json_encode($request->data());

                return Http::response([
                    'candidates' => [[
                        'content' => ['parts' => [[
                            'text' => json_encode([
                                'summary' => 'Scoped farm analysis completed.',
                                'recommendations' => [[
                                    'title' => 'Schedule Milling',
                                    'action_window' => 'Before March 2027',
                                    'detail' => 'Prepare hauling for peak months.',
                                    'priority' => 'medium',
                                ]],
                            ]),
                        ]]],
                    ]],
                ], 200);
            },
        ]);

        $this->actingAs($admin)->post(route('forecasts.store'), [
            'scope' => (string) $farmA->id,
            'target_metric' => ForecastRun::METRIC_HARVEST_MT,
            'frequency' => ForecastRun::FREQ_MONTHLY,
            'horizon' => 3,
        ])->assertRedirect();

        $this->assertStringContainsString($farmAExpenses, $capturedPrompt);
        $this->assertStringNotContainsString($allFarmsExpenses, $capturedPrompt);
        $this->assertStringContainsString('computed_facts', $capturedPrompt);
        $this->assertStringContainsString('active_area_hectares', $capturedPrompt);
        $this->assertStringContainsString('top_expense_categories', $capturedPrompt);

        $latestRun = ForecastRun::query()->latest('id')->firstOrFail();
        $this->assertSame('Before March 2027', $latestRun->ai_recommendations[0]['action_window'] ?? null);

        $this->actingAs($admin)
            ->get(route('forecasts.show', $latestRun))
            ->assertOk()
            ->assertSee('Before March 2027');

        // Verify SarimaForecastService excludes future-dated records and anchors trailing series to last completed period
        $plot = $farmA->plots()->firstOrFail();
        $cycle = CroppingCycle::query()->where('farm_plot_id', $plot->id)->firstOrFail();

        HarvestRecord::query()->create([
            'farm_plot_id' => $plot->id,
            'cropping_cycle_id' => $cycle->id,
            'recorded_by' => $admin->id,
            'harvest_date' => Carbon::now()->addYears(2)->toDateString(),
            'quantity' => 999.000,
            'unit' => HarvestRecord::UNIT_TONS,
        ]);

        /** @var SarimaForecastService $sarima */
        $sarima = app(SarimaForecastService::class);
        $series = $sarima->aggregateFromDatabase($admin, ForecastRun::METRIC_HARVEST_MT, ForecastRun::FREQ_MONTHLY, $farmA->id);
        $lastCompletedMonth = Carbon::now()->startOfMonth()->subMonth()->format('Y-m');
        $this->assertSame($lastCompletedMonth, end($series)['period']);
    }

    public function test_computed_facts_uses_same_periods_last_year_when_available_and_falls_back_for_short_history(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        // 18 months of history (2025-01 .. 2026-06) with distinct seasonal values:
        // Prior-year matching months (2025-07 .. 2025-12) sum to 600.0,
        // while immediately preceding 6 months (2026-01 .. 2026-06) sum to 60.0.
        $historical = [];
        for ($m = 1; $m <= 12; $m++) {
            $historical[] = [
                'period' => sprintf('2025-%02d', $m),
                'value' => $m >= 7 ? 100.0 : 10.0,
            ];
        }
        for ($m = 1; $m <= 6; $m++) {
            $historical[] = [
                'period' => sprintf('2026-%02d', $m),
                'value' => 10.0,
            ];
        }
        $forecast = [];
        for ($m = 7; $m <= 12; $m++) {
            $forecast[] = [
                'period' => sprintf('2026-%02d', $m),
                'forecast' => 110.0,
                'lower' => 95.0,
                'upper' => 125.0,
            ];
        }

        $longRun = ForecastRun::query()->create([
            'user_id' => $admin->id,
            'target_metric' => ForecastRun::METRIC_HARVEST_MT,
            'data_source' => ForecastRun::SOURCE_DATABASE,
            'source_label' => 'All Registered Farms',
            'frequency' => ForecastRun::FREQ_MONTHLY,
            'horizon' => 6,
            'model_used' => 'SARIMA(1,0,0)(1,0,0,12)',
            'is_fallback' => false,
            'historical_count' => count($historical),
            'historical_series' => $historical,
            'forecast_series' => $forecast,
            'metrics' => ['mae' => 5.0, 'rmse' => 6.0, 'mape' => 8.0, 'accuracy_rating' => 'High Accuracy'],
        ]);

        config()->set('services.gemini.api_key', 'test-facts-key');

        $capturedPayloads = [];
        Http::fake([
            'generativelanguage.googleapis.com/*' => function (Request $request) use (&$capturedPayloads) {
                $capturedPayloads[] = $request->data();

                return Http::response([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => 'Grounded reply.']]],
                    ]],
                ], 200);
            },
        ]);

        $this->actingAs($admin)
            ->postJson(route('forecasts.ask-ai', $longRun), ['question' => 'Summarize the outlook'])
            ->assertOk();

        $sysTextLong = (string) ($capturedPayloads[0]['systemInstruction']['parts'][0]['text'] ?? '');
        $this->assertStringContainsString('FORECAST DATA: ', $sysTextLong);
        $jsonLong = json_decode(explode('FORECAST DATA: ', $sysTextLong, 2)[1], true);

        $this->assertSame('same_periods_last_year', $jsonLong['computed_facts']['comparison_basis']);
        $this->assertSame('same months last year', $jsonLong['computed_facts']['comparison_label']);
        $this->assertEquals(600.0, $jsonLong['computed_facts']['prior_equivalent_total']);
        $this->assertEquals(10.0, $jsonLong['computed_facts']['change_vs_prior_pct']);

        // Short history (5 months) without prior-year overlap falls back to immediately_preceding_periods
        $shortRun = ForecastRun::query()->create([
            'user_id' => $admin->id,
            'target_metric' => ForecastRun::METRIC_HARVEST_MT,
            'data_source' => ForecastRun::SOURCE_DATABASE,
            'source_label' => 'All Registered Farms',
            'frequency' => ForecastRun::FREQ_MONTHLY,
            'horizon' => 3,
            'model_used' => 'Seasonal Mean Baseline',
            'is_fallback' => true,
            'historical_count' => 5,
            'historical_series' => [
                ['period' => '2026-02', 'value' => 20.0],
                ['period' => '2026-03', 'value' => 30.0],
                ['period' => '2026-04', 'value' => 40.0],
                ['period' => '2026-05', 'value' => 50.0],
                ['period' => '2026-06', 'value' => 60.0],
            ],
            'forecast_series' => [
                ['period' => '2026-07', 'forecast' => 75.0, 'lower' => 60.0, 'upper' => 90.0],
                ['period' => '2026-08', 'forecast' => 75.0, 'lower' => 60.0, 'upper' => 90.0],
                ['period' => '2026-09', 'forecast' => 75.0, 'lower' => 60.0, 'upper' => 90.0],
            ],
            'metrics' => ['mae' => 5.0, 'rmse' => 6.0, 'mape' => 12.0, 'accuracy_rating' => 'Good Forecast'],
        ]);

        $this->actingAs($admin)
            ->postJson(route('forecasts.ask-ai', $shortRun), ['question' => 'Summarize the outlook'])
            ->assertOk();

        $sysTextShort = (string) ($capturedPayloads[1]['systemInstruction']['parts'][0]['text'] ?? '');
        $jsonShort = json_decode(explode('FORECAST DATA: ', $sysTextShort, 2)[1], true);

        $this->assertSame('immediately_preceding_periods', $jsonShort['computed_facts']['comparison_basis']);
        $this->assertEquals(150.0, $jsonShort['computed_facts']['prior_equivalent_total']);
        $this->assertEquals(50.0, $jsonShort['computed_facts']['change_vs_prior_pct']);
    }

    public function test_ask_ai_sends_multiturn_history_rich_farm_context_and_concatenates_multipart_gemini_response(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(HistoricalForecastSeeder::class);

        $admin = User::query()->where('role', User::ROLE_ADMIN)->firstOrFail();

        $this->actingAs($admin)->post(route('forecasts.store'), [
            'target_metric' => ForecastRun::METRIC_HARVEST_MT,
            'frequency' => ForecastRun::FREQ_MONTHLY,
            'horizon' => 6,
        ])->assertRedirect();

        $run = ForecastRun::query()->latest('id')->firstOrFail();

        config()->set('services.gemini.api_key', 'test-multiturn-key');

        $capturedRequest = null;
        Http::fake([
            'generativelanguage.googleapis.com/*' => function (Request $request) use (&$capturedRequest) {
                $capturedRequest = $request->data();

                return Http::response([
                    'candidates' => [[
                        'content' => [
                            'parts' => [
                                ['thought' => true, 'text' => 'Internal reasoning that must be stripped.'],
                                ['text' => 'First part of answer. '],
                                ['text' => 'Second part of answer.'],
                            ],
                        ],
                    ]],
                ], 200);
            },
        ]);

        $response = $this->actingAs($admin)
            ->postJson(route('forecasts.ask-ai', $run), [
                'question' => 'Can you explain point #1 further?',
                'history' => [
                    ['role' => 'user', 'text' => 'Which plot yields the most?'],
                    ['role' => 'assistant', 'text' => 'Your top recorded plot leads in total harvest.'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('provider', 'gemini');

        $answer = (string) $response->json('answer');
        $this->assertSame('First part of answer. Second part of answer.', $answer);
        $this->assertStringNotContainsString('Internal reasoning', $answer);

        $this->assertIsArray($capturedRequest);
        $sysText = (string) ($capturedRequest['systemInstruction']['parts'][0]['text'] ?? '');
        $this->assertStringContainsString('top_plots_by_harvest', $sysText);
        $this->assertStringContainsString('total_recorded_harvest_mt', $sysText);
        $this->assertStringContainsString('recent_12m_expenses_php', $sysText);
        $this->assertStringContainsString('active_cropping_cycles', $sysText);
        $this->assertStringContainsString('forecast_generated_at', $sysText);

        $jsonPayload = json_decode(explode('FORECAST DATA: ', $sysText, 2)[1], true);
        $this->assertCount(min(24, count($run->historical_series ?? [])), $jsonPayload['recent_historical']);

        $contents = $capturedRequest['contents'] ?? [];
        $this->assertCount(3, $contents);
        $this->assertSame('user', $contents[0]['role']);
        $this->assertSame('model', $contents[1]['role']);
        $this->assertSame('user', $contents[2]['role']);
        $this->assertSame('Can you explain point #1 further?', $contents[2]['parts'][0]['text']);
    }

    public function test_offline_ask_ai_uses_farm_context_and_answers_specific_period_queries_factually(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(HistoricalForecastSeeder::class);

        $admin = User::query()->where('role', User::ROLE_ADMIN)->firstOrFail();

        $this->actingAs($admin)->post(route('forecasts.store'), [
            'target_metric' => ForecastRun::METRIC_HARVEST_MT,
            'frequency' => ForecastRun::FREQ_MONTHLY,
            'horizon' => 6,
        ])->assertRedirect();

        $run = ForecastRun::query()->latest('id')->firstOrFail();

        /** @var ProductionMetricsService $metrics */
        $metrics = app(ProductionMetricsService::class);
        $expenseSummary = $metrics->getExpenseSummary($admin);
        $topCategoryLabel = $expenseSummary['by_category'][0]['label'] ?? '';
        $harvestSummary = $metrics->getHarvestSummary($admin);
        $topPlotName = $harvestSummary['by_plot'][0]['plot_name'] ?? '';
        $activePlotsCount = FarmPlot::query()->accessibleBy($admin)->where('status', FarmPlot::STATUS_ACTIVE)->count();

        // 1. Expense breakdown question in offline fallback
        $expReply = $this->actingAs($admin)
            ->postJson(route('forecasts.ask-ai', $run), [
                'question' => 'What are my top expenses and budget drivers?',
            ])
            ->assertOk()
            ->assertJsonPath('provider', 'offline_fallback');

        $this->assertStringContainsString($topCategoryLabel, (string) $expReply->json('answer'));
        $this->assertStringContainsString('PHP', (string) $expReply->json('answer'));

        // 2. Plot and harvest breakdown question in offline fallback
        $plotReply = $this->actingAs($admin)
            ->postJson(route('forecasts.ask-ai', $run), [
                'question' => 'How many active plots do I have and which plot has the highest yield?',
            ])
            ->assertOk()
            ->assertJsonPath('provider', 'offline_fallback');

        $this->assertStringContainsString("{$activePlotsCount} active plot", (string) $plotReply->json('answer'));
        $this->assertStringContainsString($topPlotName, (string) $plotReply->json('answer'));

        // 3. Specific forecast month lookup in offline fallback
        $firstPoint = $run->forecast_series[0];
        $firstPeriodLabel = Carbon::createFromFormat('Y-m', (string) $firstPoint['period'])->format('F Y');
        $expectedFormattedVal = number_format((float) $firstPoint['forecast'], 2).' MT';

        $periodReply = $this->actingAs($admin)
            ->postJson(route('forecasts.ask-ai', $run), [
                'question' => "What is the forecast for {$firstPeriodLabel}?",
            ])
            ->assertOk()
            ->assertJsonPath('provider', 'offline_fallback');

        $this->assertStringContainsString($firstPeriodLabel, (string) $periodReply->json('answer'));
        $this->assertStringContainsString($expectedFormattedVal, (string) $periodReply->json('answer'));
    }

    public function test_ask_ai_persists_chat_history_in_database_restores_on_reload_and_clears_per_user(): void
    {
        $this->seed(PsaBenchmarkSeeder::class);

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $otherAdmin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post(route('forecasts.store'), [
            'scope' => PsaSugarcaneBenchmark::DATASET_REGION_VI,
            'target_metric' => ForecastRun::METRIC_HARVEST_MT,
            'frequency' => ForecastRun::FREQ_QUARTERLY,
            'horizon' => 4,
        ])->assertRedirect();

        $run = ForecastRun::query()->latest('id')->firstOrFail();

        config()->set('services.gemini.api_key', 'test-persist-key');

        $capturedRequests = [];
        Http::fake([
            'generativelanguage.googleapis.com/*' => function (Request $request) use (&$capturedRequests) {
                $capturedRequests[] = $request->data();
                $turnNumber = count($capturedRequests);

                return Http::response([
                    'candidates' => [[
                        'content' => ['parts' => [[
                            'text' => $turnNumber === 1
                                ? 'Q1 is your strongest milling quarter.'
                                : 'Prepare hauling trucks at least 3 weeks before Q1.',
                        ]]],
                    ]],
                ], 200);
            },
        ]);

        // 1. First question saved to DB
        $this->actingAs($admin)
            ->postJson(route('forecasts.ask-ai', $run), [
                'question' => 'Which quarter is strongest?',
            ])
            ->assertOk()
            ->assertJsonPath('answer', 'Q1 is your strongest milling quarter.');

        $this->assertDatabaseHas('forecast_run_messages', [
            'forecast_run_id' => $run->id,
            'user_id' => $admin->id,
            'question' => 'Which quarter is strongest?',
            'answer' => 'Q1 is your strongest milling quarter.',
        ]);

        // 2. Reloading the forecast page restores the saved Q&A
        $this->actingAs($admin)
            ->get(route('forecasts.show', $run))
            ->assertOk()
            ->assertSee('Which quarter is strongest?')
            ->assertSee('Q1 is your strongest milling quarter.');

        // 3. Follow-up question WITHOUT client-sent history still sends server-side DB history to Gemini
        $this->actingAs($admin)
            ->postJson(route('forecasts.ask-ai', $run), [
                'question' => 'How should we prepare for it?',
            ])
            ->assertOk()
            ->assertJsonPath('answer', 'Prepare hauling trucks at least 3 weeks before Q1.');

        $secondContents = $capturedRequests[1]['contents'] ?? [];
        $this->assertCount(3, $secondContents);
        $this->assertSame('Which quarter is strongest?', $secondContents[0]['parts'][0]['text']);
        $this->assertSame('Q1 is your strongest milling quarter.', $secondContents[1]['parts'][0]['text']);
        $this->assertSame('How should we prepare for it?', $secondContents[2]['parts'][0]['text']);

        // 4. Another user's messages on the same run stay isolated when admin clears their own chat
        ForecastRunMessage::query()->create([
            'forecast_run_id' => $run->id,
            'user_id' => $otherAdmin->id,
            'question' => 'Other user question',
            'answer' => 'Other user answer',
            'provider' => 'offline_fallback',
            'model' => 'canetrack-offline-advisor',
            'latency_ms' => 10,
        ]);

        $this->actingAs($admin)
            ->deleteJson(route('forecasts.clear-ai', $run))
            ->assertOk()
            ->assertJsonPath('cleared', true);

        $this->assertDatabaseMissing('forecast_run_messages', [
            'forecast_run_id' => $run->id,
            'user_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('forecast_run_messages', [
            'forecast_run_id' => $run->id,
            'user_id' => $otherAdmin->id,
        ]);
    }

    public function test_offline_qa_does_not_hijack_hiligaynon_may_or_more_and_falls_back_on_malformed_gemini_json(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(HistoricalForecastSeeder::class);

        $admin = User::query()->where('role', User::ROLE_ADMIN)->firstOrFail();

        $this->actingAs($admin)->post(route('forecasts.store'), [
            'target_metric' => ForecastRun::METRIC_EXPENSES_PHP,
            'frequency' => ForecastRun::FREQ_MONTHLY,
            'horizon' => 6,
        ])->assertRedirect();

        $run = ForecastRun::query()->latest('id')->firstOrFail();

        // 1. Hiligaynon budget starter question containing "may" must answer expenses, not May (-05)
        $hilBudgetReply = $this->actingAs($admin)
            ->withSession(['locale' => 'hil'])
            ->postJson(route('forecasts.ask-ai', $run), [
                'question' => 'Diin nga tiyempo ang may pinakadaku nga kinahanglanon nga badyet kag paano kami maghanda?',
            ])
            ->assertOk()
            ->assertJsonPath('provider', 'offline_fallback');

        $this->assertStringContainsString('Pinakadako nga mga Gasto', (string) $hilBudgetReply->json('answer'));

        // 2. Hiligaynon technical metrics question responds in Hiligaynon
        $hilMetricsReply = $this->actingAs($admin)
            ->withSession(['locale' => 'hil'])
            ->postJson(route('forecasts.ask-ai', $run), [
                'question' => 'Ipaathag ang MAPE kag RMSE sang sini nga SARIMA model.',
            ])
            ->assertOk()
            ->assertJsonPath('provider', 'offline_fallback');

        $this->assertStringContainsString('teknikal nga sukdanan', (string) $hilMetricsReply->json('answer'));

        // 3. English question with "more" + "fertilizer" routes to expenses, not generic detail summary
        $moreExpReply = $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->postJson(route('forecasts.ask-ai', $run), [
                'question' => 'Should we budget more for fertilizer this season?',
            ])
            ->assertOk()
            ->assertJsonPath('provider', 'offline_fallback');

        $this->assertStringContainsString('Top Cost Drivers', (string) $moreExpReply->json('answer'));

        // 4. Primary Gemini 200 with malformed JSON falls back to backup Gemini model
        config()->set('services.gemini.api_key', 'test-json-fallback-key');
        config()->set('services.gemini.model', 'gemini-3.5-flash-lite');
        config()->set('services.gemini.fallback_models', ['gemini-3.1-flash-lite']);

        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'not valid json {{{']]],
                ]],
            ], 200),
            'generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-lite:generateContent' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'summary' => 'Backup Gemini model recovered after malformed primary JSON.',
                            'recommendations' => [[
                                'title' => 'Reserve Fertilizer Cash',
                                'detail' => 'Set aside cash ahead of peak spending.',
                                'priority' => 'high',
                            ]],
                        ]),
                    ]]],
                ]],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->postJson(route('forecasts.regenerate-ai', $run))
            ->assertOk()
            ->assertJsonPath('provider', 'gemini')
            ->assertJsonPath('model', 'gemini-3.1-flash-lite')
            ->assertJsonPath('summary', 'Backup Gemini model recovered after malformed primary JSON.');
    }
}
