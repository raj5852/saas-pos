<?php

namespace App\Models;

use App\Services\OrderSmsTemplate;
use Database\Seeders\TenantDefaultsSeeder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'end_date'])]
class Tenant extends Model
{
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function shopUser(): HasOne
    {
        return $this->hasOne(User::class)->where('is_superadmin', false);
    }

    /**
     * @param  array{
     *     name: string,
     *     end_date?: string|null,
     *     admin_email: string,
     *     admin_password: string,
     *     address?: string|null,
     *     phone?: string|null,
     * }  $data
     */
    public static function provision(array $data): self
    {
        return DB::transaction(function () use ($data): self {
            $tenant = static::query()->create([
                'name' => $data['name'],
                'end_date' => $data['end_date'] ?? null,
            ]);

            $shopUser = User::query()->create([
                'tenant_id' => $tenant->id,
                'name' => $data['name'],
                'email' => $data['admin_email'],
                'password' => $data['admin_password'],
                'is_superadmin' => false,
            ]);

            $shopUser->assignOwnerRole();

            $setting = new Setting([
                'company_name' => $data['name'],
                'email' => $data['admin_email'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'order_sms_template' => OrderSmsTemplate::defaultTemplate(),
            ]);
            $setting->tenant_id = $tenant->id;
            $setting->save();

            (new TenantDefaultsSeeder)->run($tenant->id);

            return $tenant;
        });
    }

    /**
     * @param  array{
     *     name: string,
     *     end_date?: string|null,
     *     admin_email: string,
     *     admin_password?: string|null,
     *     address?: string|null,
     *     phone?: string|null,
     * }  $data
     */
    public function syncShopDetails(array $data): void
    {
        DB::transaction(function () use ($data): void {
            $this->update([
                'name' => $data['name'],
                'end_date' => $data['end_date'] ?? null,
            ]);

            $user = $this->shopUser()->first();

            if ($user !== null) {
                $userAttributes = [
                    'name' => $data['name'],
                    'email' => $data['admin_email'],
                ];

                if (filled($data['admin_password'] ?? null)) {
                    $userAttributes['password'] = $data['admin_password'];
                }

                $user->update($userAttributes);
            }

            $setting = Setting::query()
                ->withoutGlobalScopes()
                ->firstOrNew(['tenant_id' => $this->id]);

            if (! $setting->exists) {
                $setting->tenant_id = $this->id;
            }

            $setting->fill([
                'company_name' => $data['name'],
                'email' => $data['admin_email'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
            ]);
            $setting->save();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'end_date' => 'date',
        ];
    }
}
