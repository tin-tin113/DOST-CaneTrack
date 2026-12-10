<?php

namespace Tests\Feature;

use App\Models\AgriculturalInput;
use App\Models\AuditLog;
use App\Models\CroppingCycle;
use App\Models\Farm;
use App\Models\FarmPlot;
use App\Models\ForecastRun;
use App\Models\HarvestRecord;
use App\Models\ProductionExpense;
use App\Models\PsaSugarcaneBenchmark;
use App\Models\User;
use App\Services\SarimaForecastService;
use Carbon\Carbon;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\HistoricalForecastSeeder;
use Database\Seeders\PsaBenchmarkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('Peak');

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

        /** @var \App\Services\ProductionMetricsService $metrics */
        $metrics = app(\App\Services\ProductionMetricsService::class);
        $farmAExpenses = $metrics->getExpenseSummary($admin, ['farm_id' => $farmA->id])['total_recorded_expenses'];
        $allFarmsExpenses = $metrics->getExpenseSummary($admin)['total_recorded_expenses'];
        $this->assertNotSame($farmAExpenses, $allFarmsExpenses);

        config()->set('services.gemini.api_key', 'test-scoped-context-key');

        $capturedPrompt = '';
        Http::fake([
            'generativelanguage.googleapis.com/*' => function (\Illuminate\Http\Client\Request $request) use (&$capturedPrompt) {
                $capturedPrompt = json_encode($request->data());

                return Http::response([
                    'candidates' => [[
                        'content' => ['parts' => [[
                            'text' => json_encode([
                                'summary' => 'Scoped farm analysis completed.',
                                'recommendations' => [[
                                    'title' => 'Schedule Milling',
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
}
