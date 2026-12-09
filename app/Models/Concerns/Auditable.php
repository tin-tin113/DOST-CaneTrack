<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    /**
     * Default attributes excluded from audit payloads.
     *
     * @var list<string>
     */
    protected static array $defaultAuditExcluded = [
        'password',
        'remember_token',
        'created_at',
        'updated_at',
        'email_verified_at',
    ];

    public static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            if (AuditLog::isPaused()) {
                return;
            }

            $newValues = $model->filterAuditAttributes($model->getAttributes());

            AuditLog::record(
                event: AuditLog::EVENT_CREATED,
                auditable: $model,
                oldValues: null,
                newValues: $newValues,
            );
        });

        static::updated(function (Model $model): void {
            if (AuditLog::isPaused()) {
                return;
            }

            $changes = $model->filterAuditAttributes($model->getChanges());

            if ($changes === []) {
                return;
            }

            $oldValues = [];
            foreach (array_keys($changes) as $key) {
                $oldValues[$key] = $model->normalizeAuditValue($model->getOriginal($key));
            }

            AuditLog::record(
                event: AuditLog::EVENT_UPDATED,
                auditable: $model,
                oldValues: $oldValues,
                newValues: $changes,
            );
        });

        static::deleted(function (Model $model): void {
            if (AuditLog::isPaused()) {
                return;
            }

            $oldValues = $model->filterAuditAttributes($model->getOriginal());

            AuditLog::record(
                event: AuditLog::EVENT_DELETED,
                auditable: $model,
                oldValues: $oldValues,
                newValues: null,
            );
        });
    }

    /**
     * Filter out excluded/hidden attributes and normalize values for JSON storage.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function filterAuditAttributes(array $attributes): array
    {
        $excluded = array_merge(
            self::$defaultAuditExcluded,
            $this->getHidden(),
            property_exists($this, 'auditExclude') ? $this->auditExclude : [],
        );

        $filtered = [];

        foreach ($attributes as $key => $value) {
            if (in_array($key, $excluded, true)) {
                continue;
            }

            $filtered[$key] = $this->normalizeAuditValue($value);
        }

        return $filtered;
    }

    protected function normalizeAuditValue(mixed $value): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return $value;
    }
}
