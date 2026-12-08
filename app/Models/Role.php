<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role as SpatieRole;

#[Fillable(['name', 'guard_name', 'tenant_id'])]
class Role extends SpatieRole
{
    public const OWNER = 'owner';

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    protected static function booted(): void
    {
        static::creating(function (Role $role): void {
            if ($role->getAttribute('tenant_id') !== null) {
                return;
            }

            $tenantId = getPermissionsTeamId();

            if ($tenantId !== null) {
                $role->tenant_id = $tenantId;
            }
        });

        static::updating(function (Role $role): void {
            if ($role->getOriginal('name') === self::OWNER && $role->isDirty('name')) {
                $role->name = self::OWNER;
            }
        });

        static::deleting(function (Role $role): void {
            if ($role->name === self::OWNER) {
                throw ValidationException::withMessages([
                    'name' => 'The owner role cannot be deleted.',
                ]);
            }
        });
    }
}
