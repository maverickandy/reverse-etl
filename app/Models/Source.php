<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;

class Source extends Model
{
    use HasFactory, BelongsToTenant, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'type',
        'credentials',
        'config',
        'status',
    ];

    /**
     * The attributes that are guarded from mass assignment.
     */
    protected $guarded = [
        'tenant_id',  // Never allow tenant_id manipulation via mass assignment
        'last_tested_at',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'config' => 'array',
        'last_tested_at' => 'datetime',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'credentials',
    ];

    /**
     * Get the data models for the source.
     */
    public function dataModels(): HasMany
    {
        return $this->hasMany(DataModel::class);
    }

    /**
     * Get the credentials attribute (decrypt).
     */
    public function getCredentialsAttribute($value): array
    {
        if (empty($value)) {
            return [];
        }

        return json_decode(Crypt::decryptString($value), true) ?? [];
    }

    /**
     * Set the credentials attribute (encrypt).
     */
    public function setCredentialsAttribute($value): void
    {
        if (is_array($value)) {
            $value = json_encode($value);
        }

        $this->attributes['credentials'] = Crypt::encryptString($value);
    }
}
