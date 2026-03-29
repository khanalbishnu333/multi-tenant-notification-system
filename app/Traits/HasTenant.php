<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

use Illuminate\Support\Facades\Auth;

trait HasTenant
{
    /**
     * Boot the trait.
     *
     * @return void
     */
    protected static function bootHasTenant(): void
    {
        static::creating(function ($model) {
            if (!$model->tenant_id && Auth::check()) {
                $model->tenant_id = Auth::user()->tenant_id;
            }
        });

        static::addGlobalScope('tenant', function (Builder $builder) {
            if (Auth::check()) {
                $builder->where('tenant_id', Auth::user()->tenant_id);
            }
        });
    }

    /**
     * Get the tenant associated with the model.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function tenant()
    {
        return $this->belongsTo(\App\Models\Tenant::class);
    }
}
