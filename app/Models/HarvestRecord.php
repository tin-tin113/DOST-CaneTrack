<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\HarvestRecordFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HarvestRecord extends Model
{
    /** @use HasFactory<HarvestRecordFactory> */
    use Auditable, HasFactory;

    public const UNIT_KG = 'kg';

    public const UNIT_TONS = 'tons';

    /**
     * @var array<string, string>
     */
    public const UNITS = [
        self::UNIT_KG => 'Kilograms (kg)',
        self::UNIT_TONS => 'Metric Tons (MT)',
    ];

    /**
     * Conversion multiplier to base unit (kilograms).
     *
     * @var array<string, string>
     */
    public const UNIT_TO_KG_FACTOR = [
        self::UNIT_KG => '1',
        self::UNIT_TONS => '1000',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'farm_plot_id',
        'cropping_cycle_id',
        'recorded_by',
        'harvest_date',
        'quantity',
        'unit',
        'quantity_kg',
        'remarks',
    ];

    public function auditLabel(): string
    {
        return "{$this->quantity} {$this->unit} ({$this->harvest_date?->format('Y-m-d')})";
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harvest_date' => 'date',
            'quantity' => 'decimal:3',
            'quantity_kg' => 'decimal:3',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (HarvestRecord $record): void {
            $record->quantity_kg = self::convertToKilograms(
                (string) $record->quantity,
                (string) $record->unit,
            );
        });
    }

    /**
     * Convert display harvest quantity to canonical base unit (kilograms) using BCMath.
     */
    public static function convertToKilograms(string|int|float $quantity, string $unit): string
    {
        $qtyStr = number_format((float) $quantity, 3, '.', '');
        $factor = self::UNIT_TO_KG_FACTOR[$unit] ?? '1';

        return bcmul($qtyStr, $factor, 3);
    }

    public static function kilogramsToMetricTons(string|int|float $kilograms): string
    {
        $kgStr = number_format((float) $kilograms, 3, '.', '');

        return bcdiv($kgStr, '1000', 3);
    }

    public static function formatDecimal(string|int|float $value, int $minDecimals = 2, int $maxDecimals = 3): string
    {
        $formatted = number_format((float) $value, $maxDecimals, '.', ',');

        if ($maxDecimals > $minDecimals) {
            [$intPart, $decPart] = explode('.', $formatted);
            $trimmed = rtrim($decPart, '0');
            if (strlen($trimmed) < $minDecimals) {
                $trimmed = str_pad($trimmed, $minDecimals, '0');
            }

            return $trimmed === '' ? $intPart : $intPart.'.'.$trimmed;
        }

        return $formatted;
    }

    public function farmPlot(): BelongsTo
    {
        return $this->belongsTo(FarmPlot::class);
    }

    public function croppingCycle(): BelongsTo
    {
        return $this->belongsTo(CroppingCycle::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHas('farmPlot.farm.assignedUsers', fn (Builder $sub) => $sub->where('users.id', $user->id));
    }

    public function unitLabel(): string
    {
        $key = 'canetrack.harvest_units.'.$this->unit;

        return __($key) !== $key ? __($key) : (self::UNITS[$this->unit] ?? $this->unit);
    }

    /**
     * @return array<string, string>
     */
    public static function localizedUnits(): array
    {
        $options = [];
        foreach (self::UNITS as $key => $fallback) {
            $transKey = 'canetrack.harvest_units.'.$key;
            $options[$key] = __($transKey) !== $transKey ? __($transKey) : $fallback;
        }

        return $options;
    }
}
