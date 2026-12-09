<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\FarmPlotFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FarmPlot extends Model
{
    /** @use HasFactory<FarmPlotFactory> */
    use Auditable, HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_FALLOW = 'fallow';

    public const STATUS_INACTIVE = 'inactive';

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_FALLOW => 'Fallow',
        self::STATUS_INACTIVE => 'Inactive',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'farm_id',
        'plot_code',
        'name',
        'area_hectares',
        'sugarcane_variety',
        'status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'area_hectares' => 'decimal:2',
        ];
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function auditLabel(): string
    {
        return "{$this->plot_code} — {$this->name}";
    }

    public function croppingCycles(): HasMany
    {
        return $this->hasMany(CroppingCycle::class);
    }

    public function cultivationActivities(): HasMany
    {
        return $this->hasMany(CultivationActivity::class);
    }

    public function agriculturalInputs(): HasMany
    {
        return $this->hasMany(AgriculturalInput::class);
    }

    public function productionExpenses(): HasMany
    {
        return $this->hasMany(ProductionExpense::class);
    }

    public function harvestRecords(): HasMany
    {
        return $this->hasMany(HarvestRecord::class);
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHas('farm.assignedUsers', fn (Builder $sub) => $sub->where('users.id', $user->id));
    }

    public function hasDependentRecords(): bool
    {
        return $this->croppingCycles()->exists()
            || $this->cultivationActivities()->exists()
            || $this->agriculturalInputs()->exists()
            || $this->productionExpenses()->exists()
            || $this->harvestRecords()->exists();
    }

    public function statusLabel(): string
    {
        $key = 'canetrack.statuses.'.$this->status;

        return __($key) !== $key ? __($key) : (self::STATUSES[$this->status] ?? ucfirst($this->status));
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => 'badge-soft-success',
            self::STATUS_FALLOW => 'badge-soft-warning',
            default => 'badge-soft-secondary',
        };
    }

    public static function generateNextCode(): string
    {
        $nextNumber = ((int) static::query()->max('id')) + 1;

        while (static::query()->where('plot_code', sprintf('PLT-%03d', $nextNumber))->exists()) {
            $nextNumber++;
        }

        return sprintf('PLT-%03d', $nextNumber);
    }
}
