<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForecastRun extends Model
{
    use Auditable;

    /**
     * Exclude bulky time-series and long AI text blobs from audit payloads
     * while preserving model, scope, horizon, accuracy metrics, and AI metadata.
     *
     * @var list<string>
     */
    protected array $auditExclude = [
        'historical_series',
        'forecast_series',
        'ai_summary',
        'ai_recommendations',
    ];

    public const METRIC_HARVEST_MT = 'harvest_mt';

    public const METRIC_EXPENSES_PHP = 'expenses_php';

    public const SOURCE_DATABASE = 'database';

    public const SOURCE_PSA_BENCHMARK = 'psa_benchmark';

    public const SOURCE_CSV = 'csv_upload';

    public const FREQ_MONTHLY = 'monthly';

    public const FREQ_QUARTERLY = 'quarterly';

    /**
     * @var array<string, string>
     */
    public const METRICS = [
        self::METRIC_HARVEST_MT => 'Harvest Yield (Metric Tons)',
        self::METRIC_EXPENSES_PHP => 'Production Expenses (PHP)',
    ];

    /**
     * @var array<string, string>
     */
    public const FREQUENCIES = [
        self::FREQ_MONTHLY => 'Monthly',
        self::FREQ_QUARTERLY => 'Quarterly',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'farm_id',
        'target_metric',
        'data_source',
        'source_label',
        'frequency',
        'horizon',
        'model_used',
        'is_fallback',
        'model_notice',
        'historical_count',
        'historical_series',
        'forecast_series',
        'metrics',
        'ai_provider',
        'ai_model',
        'ai_latency_ms',
        'ai_generated_at',
        'ai_summary',
        'ai_recommendations',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'horizon' => 'integer',
            'is_fallback' => 'boolean',
            'historical_count' => 'integer',
            'historical_series' => 'array',
            'forecast_series' => 'array',
            'metrics' => 'array',
            'ai_latency_ms' => 'integer',
            'ai_generated_at' => 'datetime',
            'ai_recommendations' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ForecastRunMessage::class);
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        $farmIds = $user->assignedFarms()->pluck('farms.id');

        return $query->where(function (Builder $sub) use ($user, $farmIds): void {
            $sub->where('user_id', $user->id)
                ->orWhereIn('farm_id', $farmIds);
        });
    }

    public function metricLabel(): string
    {
        return self::METRICS[$this->target_metric] ?? $this->target_metric;
    }

    public function unitShort(): string
    {
        return $this->target_metric === self::METRIC_EXPENSES_PHP ? 'PHP' : 'MT';
    }

    public function projectedTotal(): float
    {
        return round((float) collect($this->forecast_series ?? [])->sum('forecast'), 2);
    }

    /**
     * @return array{period: string, forecast: float, lower: float, upper: float}|null
     */
    public function peakForecastPeriod(): ?array
    {
        $items = collect($this->forecast_series ?? []);
        if ($items->isEmpty()) {
            return null;
        }

        /** @var array{period: string, forecast: float, lower: float, upper: float} $peak */
        $peak = $items->sortByDesc('forecast')->first();

        return $peak;
    }

    public function auditLabel(): string
    {
        return "Forecast #{$this->id} ({$this->metricLabel()} — {$this->source_label})";
    }
}
