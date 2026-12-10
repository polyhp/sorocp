<?php

namespace App\Traits;

use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

trait Auditable
{
    use LogsActivity;

    /**
     * Configure automatic ActivityLog tracking for the model.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName($this->auditLogName())
            ->logOnly($this->auditAttributes())
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName): string => $this->auditDescriptionForEvent($eventName));
    }

    /**
     * Default log name derived from the model's database table.
     */
    protected function auditLogName(): string
    {
        return $this->getTable();
    }

    /**
     * Attributes tracked by default (all fillable columns unless overridden).
     *
     * @return array<int, string>
     */
    protected function auditAttributes(): array
    {
        return $this->getFillable();
    }

    /**
     * French description for model lifecycle events.
     */
    protected function auditDescriptionForEvent(string $eventName): string
    {
        $label = class_basename($this);

        return match ($eventName) {
            'created' => "Création ({$label})",
            'updated' => "Modification ({$label})",
            'deleted' => "Suppression ({$label})",
            default => "{$eventName} ({$label})",
        };
    }
}
