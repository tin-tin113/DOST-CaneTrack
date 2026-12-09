<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\CroppingCycleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CroppingCycle extends Model
{
    /** @use HasFactory<CroppingCycleFactory> */
    use Auditable, HasFactory;

    public const STATUS_PLANNED = 'planned';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_HARVESTED = 'harvested';

    public const STATUS_CLOSED = 'closed';

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_PLANNED => 'Planned',
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_HARVESTED => 'Harvested',
        self::STATUS_CLOSED => 'Closed',
    ];

    /**
     * @var array<string, string>
     */
    public const CROP_TYPES = [
        'Plant Cane' => 'Plant Cane',
        'Ratoon 1' => '1st Ratoon',
        'Ratoon 2' => '2nd Ratoon',
        'Ratoon 3+' => '3rd+ Ratoon',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'farm_plot_id',
        'cycle_code',
        'cycle_name',
        'crop_type',
        'planting_date',
        'expected_harvest_date',
        'actual_harvest_date',
        'status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'planting_date' => 'date',
            'expected_harvest_date' => 'date',
            'actual_harvest_date' => 'date',
        ];
    }

    public function farmPlot(): BelongsTo
    {
        return $this->belongsTo(FarmPlot::class);
    }

    public function auditLabel(): string
    {
        return "{$this->cycle_code} — {$this->cycle_name}";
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

        return $query->whereHas('farmPlot.farm.assignedUsers', fn (Builder $sub) => $sub->where('users.id', $user->id));
    }

    public function hasDependentRecords(): bool
    {
        return $this->cultivationActivities()->exists()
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
            self::STATUS_PLANNED => 'badge-soft-info',
            self::STATUS_HARVESTED => 'badge-soft-warning',
            default => 'badge-soft-secondary',
        };
    }

    public function cropTypeLabel(): string
    {
        if (! filled($this->crop_type)) {
            return '';
        }

        $key = 'canetrack.crop_types.'.$this->crop_type;

        return __($key) !== $key
            ? __($key)
            : (self::CROP_TYPES[$this->crop_type] ?? $this->crop_type);
    }

    /**
     * @return array<string, string>
     */
    public static function localizedCropTypes(): array
    {
        $options = [];
        foreach (self::CROP_TYPES as $key => $fallback) {
            $transKey = 'canetrack.crop_types.'.$key;
            $options[$key] = __($transKey) !== $transKey ? __($transKey) : $fallback;
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public static function localizedStatuses(): array
    {
        $options = [];
        foreach (self::STATUSES as $key => $fallback) {
            $transKey = 'canetrack.statuses.'.$key;
            $options[$key] = __($transKey) !== $transKey ? __($transKey) : $fallback;
        }

        return $options;
    }

    public static function generateNextCode(): string
    {
        $nextNumber = ((int) static::query()->max('id')) + 1;
        $year = now()->format('Y');

        while (static::query()->where('cycle_code', sprintf('CYC-%s-%03d', $year, $nextNumber))->exists()) {
            $nextNumber++;
        }

        return sprintf('CYC-%s-%03d', $year, $nextNumber);
    }
}
