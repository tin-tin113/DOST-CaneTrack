<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_RECORDKEEPER = 'recordkeeper';

    /**
     * @var array<string, string>
     */
    public const ROLES = [
        self::ROLE_ADMIN => 'Administrator',
        self::ROLE_RECORDKEEPER => 'Farm Recordkeeper',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'role',
        'is_active',
        'phone',
        'preferred_locale',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isRecordkeeper(): bool
    {
        return $this->role === self::ROLE_RECORDKEEPER;
    }

    public function roleLabel(): string
    {
        return __('canetrack.roles.'.$this->role) !== 'canetrack.roles.'.$this->role
            ? __('canetrack.roles.'.$this->role)
            : (self::ROLES[$this->role] ?? ucfirst($this->role));
    }

    /**
     * Farms assigned to this user (for Farm Recordkeepers).
     */
    public function assignedFarms(): BelongsToMany
    {
        return $this->belongsToMany(Farm::class, 'farm_user')
            ->withPivot('assigned_at')
            ->withTimestamps();
    }

    public function cultivationActivities(): HasMany
    {
        return $this->hasMany(CultivationActivity::class, 'recorded_by');
    }

    public function agriculturalInputs(): HasMany
    {
        return $this->hasMany(AgriculturalInput::class, 'recorded_by');
    }

    public function productionExpenses(): HasMany
    {
        return $this->hasMany(ProductionExpense::class, 'recorded_by');
    }

    public function harvestRecords(): HasMany
    {
        return $this->hasMany(HarvestRecord::class, 'recorded_by');
    }

    /**
     * Return farm IDs accessible to this user.
     *
     * @return Collection<int, int>
     */
    public function accessibleFarmIds(): Collection
    {
        if ($this->isAdmin()) {
            return Farm::query()->pluck('id');
        }

        return $this->assignedFarms()->pluck('farms.id');
    }

    /**
     * Return plot IDs accessible to this user.
     *
     * @return Collection<int, int>
     */
    public function accessiblePlotIds(): Collection
    {
        if ($this->isAdmin()) {
            return FarmPlot::query()->pluck('id');
        }

        return FarmPlot::query()
            ->whereIn('farm_id', $this->accessibleFarmIds())
            ->pluck('id');
    }

    public function canAccessFarm(int $farmId): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->assignedFarms()->where('farms.id', $farmId)->exists();
    }

    public function canAccessPlot(int $plotId): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return FarmPlot::query()
            ->where('id', $plotId)
            ->whereHas('farm.assignedUsers', fn ($query) => $query->where('users.id', $this->id))
            ->exists();
    }

    public function auditLabel(): string
    {
        return "{$this->name} ({$this->email})";
    }
}
