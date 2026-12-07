<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;

#[Fillable(['name', 'email', 'password', 'tenant_id', 'is_superadmin'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    public const IMPERSONATOR_SESSION_KEY = 'impersonator_id';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
