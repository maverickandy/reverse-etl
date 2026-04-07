<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SyncRun extends Model
{
    use BelongsToTenant, HasFactory;
    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'tenant_id',
        'sync_id',
        'workflow_id',
        'status',
        'records_extracted',
        'records_loaded',
        'records_failed',
        'error_message',
        'started_at',
        'completed_at',
        'duration_seconds',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'records_extracted' => 'integer',
        'records_loaded' => 'integer',
        'records_failed' => 'integer',
        'duration_seconds' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Get the sync that owns the sync run.
     */
    public function sync(): BelongsTo
    {
        return $this->belongsTo(Sync::class);
    }

    /**
     * Get the logs for the sync run.
     */
    public function logs(): HasMany
    {
        return $this->hasMany(SyncLog::class);
    }
}
