<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DataModel extends Model
{
    use HasFactory, BelongsToTenant, SoftDeletes;

    /**
     * The table associated with the model.
     */
    protected $table = 'models';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'source_id',
        'name',
        'description',
        'query',
        'query_type',
        'primary_key',
    ];

    /**
     * The attributes that are guarded from mass assignment.
     */
    protected $guarded = [
        'tenant_id',  // Never allow tenant_id manipulation via mass assignment
    ];

    /**
     * Get the source that owns the data model.
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    /**
     * Get the syncs for the data model.
     */
    public function syncs(): HasMany
    {
        return $this->hasMany(Sync::class, 'model_id');
    }
}
