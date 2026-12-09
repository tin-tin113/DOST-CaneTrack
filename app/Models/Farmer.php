<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\FarmerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Farmer extends Model
{
    /** @use HasFactory<FarmerFactory> */
    use Auditable, HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const DEFAULT_ADDRESS = 'Brgy. Matab-ang, Talisay City, Negros Occidental';

    /**
     * Standardized address options within Barangay Matab-ang, Talisay City, Negros Occidental.
     *
     * @var list<string>
     */
    public const ADDRESS_OPTIONS = [
        'Hacienda Mana-ul, Brgy. Matab-ang, Talisay City, Negros Occidental',
        'Hacienda Gusa, Brgy. Matab-ang, Talisay City, Negros Occidental',
        'Hacienda Bongyod, Brgy. Matab-ang, Talisay City, Negros Occidental',
        'Brgy. Matab-ang Proper, Talisay City, Negros Occidental',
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
        'farmer_code',
        'full_name',
        'contact_number',
        'address_barangay',
        'registration_date',
        'status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'registration_date' => 'date',
        ];
    }

    public function farms(): HasMany
    {
        return $this->hasMany(Farm::class);
    }

    public function auditLabel(): string
    {
        return "{$this->farmer_code} — {$this->full_name}";
    }

    public function plots(): HasManyThrough
    {
        return $this->hasManyThrough(FarmPlot::class, Farm::class);
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHas('farms.assignedUsers', fn (Builder $sub) => $sub->where('users.id', $user->id));
    }

    public function hasDependentRecords(): bool
    {
        return $this->farms()->exists();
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

        while (static::query()->where('farmer_code', sprintf('FRM-%04d', $nextNumber))->exists()) {
            $nextNumber++;
        }

        return sprintf('FRM-%04d', $nextNumber);
    }
}
