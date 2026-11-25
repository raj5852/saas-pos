<?php

namespace App\Models\Concerns;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

#[ScopedBy(TenantScope::class)]
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::creating(function (Model $model): void {
            if ($model->getAttribute('tenant_id') !== null) {
                return;
            }

            $tenantId = static::currentTenantId();

            if ($tenantId === null) {
                return;
            }

            $model->setAttribute('tenant_id', $tenantId);
        });

        static::updating(function (Model $model): bool {
            $tenantId = static::currentTenantId();

            if ($tenantId !== null && (string) $model->getOriginal('tenant_id') !== (string) $tenantId) {
                return false;
            }

            if ($model->isDirty('tenant_id')) {
                $model->setAttribute('tenant_id', $model->getOriginal('tenant_id'));
            }

            return true;
        });

        static::deleting(function (Model $model): bool {
            $tenantId = static::currentTenantId();

            if ($tenantId === null) {
                return true;
            }

            return (string) $model->getAttribute('tenant_id') === (string) $tenantId;
        });
    }

    protected static function currentTenantId(): mixed
    {
        if (! Auth::hasUser() || Auth::user()->tenant_id === null) {
            return null;
        }

        return Auth::user()->tenant_id;
    }
}
