<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\CultivationActivityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CultivationActivity extends Model
{
    /** @use HasFactory<CultivationActivityFactory> */
    use Auditable, HasFactory;

    public const TYPE_LAND_PREPARATION = 'land_preparation';

    public const TYPE_PLANTING = 'planting';

    public const TYPE_FERTILIZER_APPLICATION = 'fertilizer_application';

    public const TYPE_WEEDING = 'weeding';

    public const TYPE_IRRIGATION = 'irrigation';

    public const TYPE_PEST_MANAGEMENT = 'pest_management';

    public const TYPE_OTHER = 'other';

    /**
     * @var array<string, string>
     */
    public const ACTIVITY_TYPES = [
        self::TYPE_LAND_PREPARATION => 'Land Preparation',
        self::TYPE_PLANTING => 'Planting',
        self::TYPE_FERTILIZER_APPLICATION => 'Fertilizer Application',
        self::TYPE_WEEDING => 'Weeding',
        self::TYPE_IRRIGATION => 'Irrigation',
        self::TYPE_PEST_MANAGEMENT => 'Pest Management',
        self::TYPE_OTHER => 'Other Cultivation Activity',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'farm_plot_id',
        'cropping_cycle_id',
        'recorded_by',
        'activity_type',
        'other_activity_name',
        'activity_date',
        'description',
        'responsible_person',
        'remarks',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
        ];
    }

    public function auditLabel(): string
    {
        $type = $this->activity_type === self::TYPE_OTHER && filled($this->other_activity_name)
            ? $this->other_activity_name
            : (self::ACTIVITY_TYPES[$this->activity_type] ?? $this->activity_type);

        return "{$type} ({$this->activity_date?->format('Y-m-d')})";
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

    public function activityTypeLabel(): string
    {
        if ($this->activity_type === self::TYPE_OTHER && filled($this->other_activity_name)) {
            $prefix = app()->getLocale() === 'hil' ? 'Iban: ' : 'Other: ';

            return $prefix.$this->other_activity_name;
        }

        $key = 'canetrack.activity_types.'.$this->activity_type;

        return __($key) !== $key
            ? __($key)
            : (self::ACTIVITY_TYPES[$this->activity_type] ?? ucfirst(str_replace('_', ' ', $this->activity_type)));
    }

    /**
     * @return array<string, string>
     */
    public static function localizedActivityTypes(): array
    {
        $options = [];
        foreach (self::ACTIVITY_TYPES as $key => $fallback) {
            $transKey = 'canetrack.activity_types.'.$key;
            $options[$key] = __($transKey) !== $transKey ? __($transKey) : $fallback;
        }

        return $options;
    }
}
