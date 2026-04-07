<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sync extends Model
{
    use BelongsToTenant, HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'tenant_id',
        'model_id',
        'destination_id',
        'name',
        'sync_mode',
        'schedule_type',
        'schedule_config',
        'field_mappings',
        'status',
        'last_run_at',
        'next_run_at',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'schedule_config' => 'array',
        'field_mappings' => 'array',
        'last_run_at' => 'datetime',
        'next_run_at' => 'datetime',
    ];

    /**
     * Get the data model that owns the sync.
     */
    public function dataModel(): BelongsTo
    {
        return $this->belongsTo(DataModel::class, 'model_id');
    }

    /**
     * Get the destination that owns the sync.
     */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    /**
     * Get the sync runs for the sync.
     */
    public function syncRuns(): HasMany
    {
        return $this->hasMany(SyncRun::class);
    }

    /**
     * Calculate the next run time based on schedule type and config.
     */
    public function calculateNextRunAt(string $scheduleType, array $scheduleConfig = []): ?Carbon
    {
        return match ($scheduleType) {
            'manual'  => null,
            'hourly'  => now()->addHour()->startOfMinute(),
            'daily'   => (function () use ($scheduleConfig): Carbon {
                [$h, $m] = explode(':', $scheduleConfig['time'] ?? '00:00');
                $next = now()->setTime((int) $h, (int) $m, 0);
                return $next->isPast() ? $next->addDay() : $next;
            })(),
            'weekly'  => (function () use ($scheduleConfig): Carbon {
                [$h, $m] = explode(':', $scheduleConfig['time'] ?? '00:00');
                return now()->next((int) ($scheduleConfig['day'] ?? 1))->setTime((int) $h, (int) $m, 0);
            })(),
            default   => null,
        };
    }
}
