<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if ($tenantId = $this->getTenantId()) {
            $builder->where($model->getTable() . '.tenant_id', $tenantId);
        }
    }

    /**
     * Get the current tenant ID.
     */
    protected function getTenantId(): ?int
    {
        // SECURITY: ONLY get tenant ID from authenticated user
        // Never allow tenant_id to be overridden from request parameters
        if (auth()->hasUser() && auth()->user()->tenant_id) {
            return auth()->user()->tenant_id;
        }

        return null;
    }
}
