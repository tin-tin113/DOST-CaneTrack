<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    public const EVENT_CREATED = 'created';

    public const EVENT_UPDATED = 'updated';

    public const EVENT_DELETED = 'deleted';

    public const EVENT_LOGIN = 'login';

    public const EVENT_LOGOUT = 'logout';

    public const EVENT_LOGIN_FAILED = 'login_failed';

    public const EVENT_PASSWORD_RESET = 'password_reset';

    public const EVENT_PASSWORD_CHANGED = 'password_changed';

    /**
     * @var array<string, string>
     */
    public const EVENTS = [
        self::EVENT_CREATED => 'Created',
        self::EVENT_UPDATED => 'Updated',
        self::EVENT_DELETED => 'Deleted',
        self::EVENT_LOGIN => 'Signed In',
        self::EVENT_LOGOUT => 'Signed Out',
        self::EVENT_LOGIN_FAILED => 'Failed Sign-In',
        self::EVENT_PASSWORD_RESET => 'Password Reset',
        self::EVENT_PASSWORD_CHANGED => 'Password Changed',
    ];

    /**
     * @var array<string, string>
     */
    public const AUDITABLE_MODELS = [
        User::class => 'User Account',
        Farmer::class => 'Farmer',
        Farm::class => 'Farm',
        FarmPlot::class => 'Farm Plot',
        CroppingCycle::class => 'Cropping Cycle',
        CultivationActivity::class => 'Cultivation Activity',
        AgriculturalInput::class => 'Agricultural Input',
        ProductionExpense::class => 'Production Expense',
        HarvestRecord::class => 'Harvest Record',
        ForecastRun::class => 'Forecast Run',
    ];

    protected static bool $paused = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'user_name',
        'event',
        'auditable_type',
        'auditable_id',
        'auditable_label',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public static function pause(): void
    {
        static::$paused = true;
    }

    public static function resume(): void
    {
        static::$paused = false;
    }

    public static function isPaused(): bool
    {
        return static::$paused;
    }

    /**
     * Execute a callback without writing audit logs.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function withoutAuditing(callable $callback): mixed
    {
        $wasPaused = static::$paused;
        static::$paused = true;

        try {
            return $callback();
        } finally {
            static::$paused = $wasPaused;
        }
    }

    /**
     * Record an audit log entry.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public static function record(
        string $event,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $auditableLabel = null,
        ?User $actor = null,
        ?string $actorName = null,
    ): ?self {
        if (static::$paused) {
            return null;
        }

        $resolvedActor = $actor ?? Auth::user();
        $request = app()->bound('request') ? request() : null;

        $label = $auditableLabel;
        if ($label === null && $auditable !== null) {
            $label = method_exists($auditable, 'auditLabel')
                ? (string) $auditable->auditLabel()
                : class_basename($auditable).' #'.$auditable->getKey();
        }

        return static::query()->create([
            'user_id' => $resolvedActor instanceof User ? $resolvedActor->id : null,
            'user_name' => $actorName ?? ($resolvedActor instanceof User ? $resolvedActor->name : null),
            'event' => $event,
            'auditable_type' => $auditable !== null ? $auditable::class : null,
            'auditable_id' => $auditable !== null ? $auditable->getKey() : null,
            'auditable_label' => $label !== null ? mb_substr($label, 0, 255) : null,
            'old_values' => $oldValues !== [] ? $oldValues : null,
            'new_values' => $newValues !== [] ? $newValues : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() !== null
                ? mb_substr((string) $request->userAgent(), 0, 500)
                : null,
            'created_at' => now(),
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    public function eventLabel(): string
    {
        return self::EVENTS[$this->event] ?? ucfirst(str_replace('_', ' ', $this->event));
    }

    public function eventBadgeClass(): string
    {
        return match ($this->event) {
            self::EVENT_CREATED => 'badge-soft-success',
            self::EVENT_UPDATED => 'badge-soft-info',
            self::EVENT_DELETED, self::EVENT_LOGIN_FAILED => 'badge-soft-danger',
            self::EVENT_LOGIN => 'bg-primary-soft',
            self::EVENT_PASSWORD_RESET, self::EVENT_PASSWORD_CHANGED => 'badge-soft-warning',
            default => 'badge-soft-secondary',
        };
    }

    public function modelLabel(): string
    {
        if ($this->auditable_type === null) {
            return 'Authentication';
        }

        return self::AUDITABLE_MODELS[$this->auditable_type] ?? class_basename($this->auditable_type);
    }

    public function actorName(): string
    {
        return $this->user?->name ?? $this->user_name ?? 'System / Guest';
    }

    /**
     * Build a list of attribute keys present in old_values or new_values.
     *
     * @return list<string>
     */
    public function changedKeys(): array
    {
        $oldKeys = is_array($this->old_values) ? array_keys($this->old_values) : [];
        $newKeys = is_array($this->new_values) ? array_keys($this->new_values) : [];

        return array_values(array_unique(array_merge($oldKeys, $newKeys)));
    }

    public static function formatValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'Yes (true)' : 'No (false)';
        }

        if (is_array($value)) {
            return (string) json_encode($value);
        }

        return (string) $value;
    }
}

