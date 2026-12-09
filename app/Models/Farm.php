<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\FarmFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Farm extends Model
{
    /** @use HasFactory<FarmFactory> */
    use Auditable, HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const BARANGAY_SCOPE = 'Brgy. Matab-ang, Talisay City, Negros Occidental';

    /**
     * Standardized farm locations within Barangay Matab-ang, Talisay City, Negros Occidental.
     *
     * @var array<string, string>
     */
    public const LOCATIONS = [
        'Hacienda Mana-ul, Brgy. Matab-ang, Talisay City, Negros Occidental' => 'Hacienda Mana-ul — Brgy. Matab-ang, Talisay City',
        'Hacienda Gusa, Brgy. Matab-ang, Talisay City, Negros Occidental' => 'Hacienda Gusa — Brgy. Matab-ang, Talisay City',
        'Hacienda Bongyod, Brgy. Matab-ang, Talisay City, Negros Occidental' => 'Hacienda Bongyod — Brgy. Matab-ang, Talisay City',
    ];

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_INACTIVE => 'Inactive',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'farm_code',
        'farmer_id',
        'name',
        'location',
        'total_area_hectares',
        'status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_area_hectares' => 'decimal:2',
        ];
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(Farmer::class);
    }

    public function auditLabel(): string
    {
        return "{$this->farm_code} — {$this->name}";
    }

    public function plots(): HasMany
    {
        return $this->hasMany(FarmPlot::class);
    }

    public function assignedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'farm_user')
            ->withPivot('assigned_at')
            ->withTimestamps();
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHas('assignedUsers', fn (Builder $sub) => $sub->where('users.id', $user->id));
    }

    public function hasDependentRecords(): bool
    {
        return $this->plots()->exists();
    }

    public function statusLabel(): string
    {
        $key = 'canetrack.statuses.'.$this->status;

        return __($key) !== $key ? __($key) : (self::STATUSES[$this->status] ?? ucfirst($this->status));
    }

    public function statusBadgeClass(): string
    {
        return $this->status === self::STATUS_ACTIVE ? 'badge-soft-success' : 'badge-soft-secondary';
    }

    public static function generateNextCode(): string
    {
        $nextNumber = ((int) static::query()->max('id')) + 1;

        while (static::query()->where('farm_code', sprintf('FARM-%03d', $nextNumber))->exists()) {
            $nextNumber++;
        }

        return sprintf('FARM-%03d', $nextNumber);
    }
}
