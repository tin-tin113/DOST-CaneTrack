<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\AgriculturalInputFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AgriculturalInput extends Model
{
    /** @use HasFactory<AgriculturalInputFactory> */
    use Auditable, HasFactory;

    public const CATEGORY_FERTILIZER = 'fertilizer';

    public const CATEGORY_PLANTING_MATERIAL = 'planting_material';

    public const CATEGORY_AGRICULTURAL_CHEMICAL = 'agricultural_chemical';

    public const CATEGORY_OTHER = 'other';

    /**
     * @var array<string, string>
     */
    public const CATEGORIES = [
        self::CATEGORY_FERTILIZER => 'Fertilizer',
        self::CATEGORY_PLANTING_MATERIAL => 'Planting Material',
        self::CATEGORY_AGRICULTURAL_CHEMICAL => 'Agricultural Chemical',
        self::CATEGORY_OTHER => 'Other Farm Input',
    ];

    /**
     * @var list<string>
     */
    public const COMMON_UNITS = [
        'bags',
        'kg',
        'liters',
        'lacsa',
        'bottles',
        'packs',
        'sacks',
        'pieces',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'farm_plot_id',
        'cropping_cycle_id',
        'recorded_by',
        'input_name',
        'input_category',
        'quantity',
        'unit',
        'unit_cost',
        'total_cost',
        'date_used',
        'remarks',
    ];

    public function auditLabel(): string
    {
        return "{$this->input_name} ({$this->quantity} {$this->unit})";
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'date_used' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (AgriculturalInput $input): void {
            $input->total_cost = self::calculateTotalCost(
                (string) $input->quantity,
                (string) $input->unit_cost,
            );
        });
    }

    /**
     * Calculate exact total cost (Quantity x Unit Cost) rounded to 2 decimal places using BCMath.
     */
    public static function calculateTotalCost(string|int|float $quantity, string|int|float $unitCost): string
    {
        $qtyStr = number_format((float) $quantity, 3, '.', '');
        $costStr = number_format((float) $unitCost, 2, '.', '');
        $rawProduct = bcmul($qtyStr, $costStr, 6);

        return self::roundBcDecimal($rawProduct, 2);
    }

    private static function roundBcDecimal(string $number, int $precision): string
    {
        if (str_contains($number, '-')) {
            return '0.00';
        }

        $half = '0.'.str_repeat('0', $precision).'5';
        $adjusted = bcadd($number, $half, $precision + 2);

        return bcadd($adjusted, '0', $precision);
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

    public function linkedExpenses(): HasMany
    {
        return $this->hasMany(ProductionExpense::class, 'agricultural_input_id');
    }

    public function hasDependentRecords(): bool
    {
        return $this->linkedExpenses()->exists();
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

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHas('farmPlot.farm.assignedUsers', fn (Builder $sub) => $sub->where('users.id', $user->id));
    }

    public function categoryLabel(): string
    {
        $key = 'canetrack.input_categories.'.$this->input_category;

        return __($key) !== $key
            ? __($key)
            : (self::CATEGORIES[$this->input_category] ?? ucfirst(str_replace('_', ' ', $this->input_category)));
    }

    /**
     * @return array<string, string>
     */
    public static function localizedCategories(): array
    {
        $options = [];
        foreach (self::CATEGORIES as $key => $fallback) {
            $transKey = 'canetrack.input_categories.'.$key;
            $options[$key] = __($transKey) !== $transKey ? __($transKey) : $fallback;
        }

        return $options;
    }
}
