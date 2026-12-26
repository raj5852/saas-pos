<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Filament\Pages\Dashboard;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Concerns\HasConversations;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'tenant_id', 'is_superadmin'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    public const IMPERSONATOR_SESSION_KEY = 'impersonator_id';

    /** @use HasFactory<UserFactory> */
    use HasConversations, HasFactory, HasRoles, Notifiable;

    public function assignOwnerRole(): void
    {
        if ($this->tenant_id === null) {
            return;
        }

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($this->tenant_id);

        try {
            $role = Role::findOrCreate(Role::OWNER);
            $permissions = Permission::query()->pluck('name');

            if ($permissions->isNotEmpty()) {
                $role->syncPermissions($permissions);
            }

            if (! $this->hasRole($role)) {
                $this->assignRole($role);
            }
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    public static function createStaff(string $name, string $email, string $password, int $roleId): self
    {
        $tenantId = Auth::user()?->tenant_id;

        if ($tenantId === null) {
            throw ValidationException::withMessages([
                'role_id' => 'Please select a role from this shop.',
            ]);
        }

        return DB::transaction(function () use ($name, $email, $password, $roleId, $tenantId): self {
            $user = static::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'tenant_id' => $tenantId,
                'is_superadmin' => false,
            ]);

            $user->assignShopRole($roleId);

            return $user;
        });
    }

    public function updateStaff(string $name, string $email, ?string $password, int $roleId): void
    {
        if ($this->hasRole(Role::OWNER)) {
            throw ValidationException::withMessages([
                'role_id' => 'The owner role cannot be changed here.',
            ]);
        }

        DB::transaction(function () use ($name, $email, $password, $roleId): void {
            $attributes = [
                'name' => $name,
                'email' => $email,
            ];

            if (filled($password)) {
                $attributes['password'] = $password;
            }

            $this->update($attributes);
            $this->assignShopRole($roleId);
        });
    }

    public function assignShopRole(int $roleId): void
    {
        if ($this->tenant_id === null) {
            throw ValidationException::withMessages([
                'role_id' => 'Please select a role from this shop.',
            ]);
        }

        $role = Role::query()
            ->whereKey($roleId)
            ->where('tenant_id', $this->tenant_id)
            ->first();

        if ($role === null || $role->name === Role::OWNER) {
            throw ValidationException::withMessages([
                'role_id' => 'Please select a role from this shop.',
            ]);
        }

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($this->tenant_id);

        try {
            $this->syncRoles([$role]);
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    public static function isImpersonating(): bool
    {
        return session()->has(self::IMPERSONATOR_SESSION_KEY);
    }

    public function impersonateShopUser(User $shopUser): void
    {
        if (! $this->is_superadmin) {
            throw new AuthorizationException('Only superadmins can impersonate shop users.');
        }

        if ($shopUser->is_superadmin || $shopUser->tenant_id === null) {
            throw new AuthorizationException('Cannot impersonate this user.');
        }

        session()->put(self::IMPERSONATOR_SESSION_KEY, $this->id);
        Auth::login($shopUser);
        session()->regenerate();
    }

    public static function leaveImpersonation(): self
    {
        $impersonatorId = session()->pull(self::IMPERSONATOR_SESSION_KEY);

        if ($impersonatorId === null) {
            throw new AuthorizationException('You are not impersonating a shop user.');
        }

        $superadmin = self::query()
            ->whereKey($impersonatorId)
            ->where('is_superadmin', true)
            ->first();

        if ($superadmin === null) {
            throw new AuthorizationException('The original superadmin session is no longer valid.');
        }

        Auth::login($superadmin);
        session()->regenerate();

        return $superadmin;
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public static function panelHomeUrl(): string
    {
        return once(function (): string {
            $dashboardUrl = Dashboard::getUrl(panel: 'user');

            if (Dashboard::canAccess()) {
                return $dashboardUrl;
            }

            foreach (Filament::getPanel('user')->getNavigation() as $group) {
                foreach ($group->getItems() as $item) {
                    $url = self::firstNavigationUrl($item);

                    if (filled($url)) {
                        return $url;
                    }
                }
            }

            return $dashboardUrl;
        });
    }

    private static function firstNavigationUrl(NavigationItem $item): ?string
    {
        if (filled($item->getUrl())) {
            return $item->getUrl();
        }

        foreach ($item->getChildItems() as $child) {
            if ($child->isVisible() && filled($child->getUrl())) {
                return $child->getUrl();
            }
        }

        return null;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'superadmin') {
            return (bool) $this->is_superadmin;
        }

        if ($panel->getId() === 'user') {
            return $this->tenant_id !== null && ! $this->is_superadmin;
        }

        return false;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_superadmin' => 'boolean',
        ];
    }
}
