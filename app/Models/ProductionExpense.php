<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\ProductionExpenseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionExpense extends Model
{
    /** @use HasFactory<ProductionExpenseFactory> */
    use Auditable, HasFactory;

    public const CATEGORY_LABOR = 'labor';

    public const CATEGORY_LAND_PREPARATION = 'land_preparation';

    public const CATEGORY_PLANTING = 'planting';

    public const CATEGORY_FERTILIZER = 'fertilizer';

    public const CATEGORY_FARM_SUPPLIES = 'farm_supplies';

    public const CATEGORY_TRANSPORTATION = 'transportation';

    public const CATEGORY_OTHER = 'other';

    /**
     * @var array<string, string>
     */
    public const CATEGORIES = [
        self::CATEGORY_LABOR => 'Labor',
        self::CATEGORY_LAND_PREPARATION => 'Land Preparation',
        self::CATEGORY_PLANTING => 'Planting',
        self::CATEGORY_FERTILIZER => 'Fertilizer (Direct)',
        self::CATEGORY_FARM_SUPPLIES => 'Farm Supplies',
        self::CATEGORY_TRANSPORTATION => 'Transportation & Hauling',
        self::CATEGORY_OTHER => 'Other Recorded Expenses',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'farm_plot_id',
        'cropping_cycle_id',
        'agricultural_input_id',
        'recorded_by',
        'category',
        'description',
        'amount',
        'expense_date',
        'remarks',
    ];

    public function auditLabel(): string
    {
        $category = self::CATEGORIES[$this->category] ?? $this->category;

        return "{$category}: ₱".number_format((float) $this->amount, 2);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expense_date' => 'date',
        ];
    }

    public function farmPlot(): BelongsTo
    {
        return $this->belongsTo(FarmPlot::class);
    }

    public function croppingCycle(): BelongsTo
    {
        return $this->belongsTo(CroppingCycle::class);
    }

    public function agriculturalInput(): BelongsTo
    {
        return $this->belongsTo(AgriculturalInput::class);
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

    /**
     * Only direct production expenses not already accounted for by an Agricultural Input record.
     */
    public function scopeDirectOnly(Builder $query): Builder
    {
        return $query->whereNull('agricultural_input_id');
    }

    public function isLinkedToInput(): bool
    {
        return $this->agricultural_input_id !== null;
    }

    public function categoryLabel(): string
    {
        $key = 'canetrack.expense_categories.'.$this->category;

        return __($key) !== $key
            ? __($key)
            : (self::CATEGORIES[$this->category] ?? ucfirst(str_replace('_', ' ', $this->category)));
    }

    /**
     * @return array<string, string>
     */
    public static function localizedCategories(): array
    {
        $options = [];
        foreach (self::CATEGORIES as $key => $fallback) {
            $transKey = 'canetrack.expense_categories.'.$key;
            $options[$key] = __($transKey) !== $transKey ? __($transKey) : $fallback;
        }

        return $options;
    }
}
