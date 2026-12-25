<?php

namespace App\Models;

use App\Enums\InvoiceLogoType;
use App\Services\OrderSmsTemplate;
use Database\Seeders\TenantDefaultsSeeder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

#[Fillable(['name', 'end_date'])]
class Tenant extends Model
{
    public const SUBSCRIPTION_NOTICE_DAYS = 7;

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function shopUser(): HasOne
    {
        return $this->hasOne(User::class)->where('is_superadmin', false);
    }

    /**
     * @return HasOne<Setting, $this>
     */
    public function setting(): HasOne
    {
        return $this->hasOne(Setting::class);
    }

    /**
     * @return HasOne<TenantInfo, $this>
     */
    public function tenantInfo(): HasOne
    {
        return $this->hasOne(TenantInfo::class);
    }

    /**
     * @return HasMany<SubscriptionHistory, $this>
     */
    public function subscriptionHistories(): HasMany
    {
        return $this->hasMany(SubscriptionHistory::class);
    }

    public function addSubscription(int $months, float $monthlyCost): SubscriptionHistory
    {
        if ($months < 1 || $months > 120) {
            throw new InvalidArgumentException('Enter a whole number of months from 1 to 120.');
        }

        if (! is_finite($monthlyCost) || $monthlyCost < 0 || $monthlyCost > 9999999999.99) {
            throw new InvalidArgumentException('Enter a valid monthly cost.');
        }

        $monthlyCost = round($monthlyCost, 2);
        $total = round($months * $monthlyCost, 2);

        if ($total > 9999999999.99) {
            throw new InvalidArgumentException('Enter a valid monthly cost.');
        }

        return DB::transaction(function () use ($months, $monthlyCost, $total): SubscriptionHistory {
            $tenant = static::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            $previous = $tenant->end_date?->toDateString();
            $base = ($previous !== null && $previous >= today()->toDateString())
                ? $tenant->end_date->copy()->startOfDay()
                : today()->startOfDay();
            $endDate = $base->addMonths($months)->toDateString();

            $tenant->update(['end_date' => $endDate]);

            return $tenant->subscriptionHistories()->create([
                'months' => $months,
                'monthly_cost' => $monthlyCost,
                'total' => $total,
                'previous_end_date' => $previous,
                'end_date' => $endDate,
            ]);
        });
    }

    /**
     * @param  array{
     *     name: string,
     *     end_date?: string|null,
     *     admin_email: string,
     *     admin_password: string,
     *     address?: string|null,
     *     phone?: string|null,
     *     whatsapp_number?: string|null,
     *     note?: string|null,
     *     sms_count?: int|string|null,
     *     ai_credit?: int|string|null,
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
                'invoice_logo_type' => InvoiceLogoType::Both,
                'order_sms_template' => OrderSmsTemplate::defaultTemplate(),
            ]);
            $setting->tenant_id = $tenant->id;
            $setting->sms_count = self::smsCountFrom($data);
            $setting->ai_credit = self::aiCreditFrom($data);
            $setting->save();

            (new TenantDefaultsSeeder)->run($tenant->id);

            $tenant->tenantInfo()->create(TenantInfo::attributesFrom($data));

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
     *     whatsapp_number?: string|null,
     *     note?: string|null,
     *     sms_count?: int|string|null,
     *     ai_credit?: int|string|null,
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

            if (array_key_exists('sms_count', $data)) {
                $setting->sms_count = self::smsCountFrom($data);
            }

            if (array_key_exists('ai_credit', $data)) {
                $setting->ai_credit = self::aiCreditFrom($data);
            }

            $setting->save();

            $this->tenantInfo()->updateOrCreate([], TenantInfo::attributesFrom($data));
        });
    }

    /**
     * @param  array{sms_count?: int|string|null}  $data
     */
    private static function smsCountFrom(array $data): int
    {
        if (! array_key_exists('sms_count', $data) || $data['sms_count'] === null || $data['sms_count'] === '') {
            return 0;
        }

        $count = $data['sms_count'];

        if (is_string($count) && preg_match('/^\d+$/', $count) === 1) {
            $count = (int) $count;
        }

        if (! is_int($count) || $count < 0 || $count > 999999999) {
            throw new InvalidArgumentException('Enter a whole SMS count from 0 to 999999999.');
        }

        return $count;
    }

    /**
     * @param  array{ai_credit?: int|string|null}  $data
     */
    private static function aiCreditFrom(array $data): int
    {
        if (! array_key_exists('ai_credit', $data) || $data['ai_credit'] === null || $data['ai_credit'] === '') {
            return 0;
        }

        $credit = $data['ai_credit'];

        if (is_string($credit) && preg_match('/^\d+$/', $credit) === 1) {
            $credit = (int) $credit;
        }

        if (! is_int($credit) || $credit < 0 || $credit > 999999999) {
            throw new InvalidArgumentException('Enter a whole AI credit from 0 to 999999999.');
        }

        return $credit;
    }

    /**
     * Days from today until end_date. Today is 0. A past date is negative. Null when the shop has no end date.
     */
    public function availableDays(): ?int
    {
        if ($this->end_date === null) {
            return null;
        }

        return (int) today()->diffInDays($this->end_date->copy()->startOfDay(), absolute: false);
    }

    /**
     * The end date when that day is already over. Null while the shop can open the panel, including a blank end date.
     */
    public static function subscriptionEndedOn(int|string|null $tenantId): ?string
    {
        if ($tenantId === null) {
            return null;
        }

        $endDate = static::query()->whereKey($tenantId)->value('end_date');

        if ($endDate instanceof \DateTimeInterface) {
            $endDate = $endDate->format('Y-m-d');
        }

        if (! is_string($endDate) || $endDate === '') {
            return null;
        }

        $endDate = substr($endDate, 0, 10);

        if ($endDate >= today()->toDateString()) {
            return null;
        }

        return $endDate;
    }

    /**
     * Shown on the shop dashboard while the end date is today or within the next 7 days.
     *
     * @return array{days: int, end_date: string}|null
     */
    public static function subscriptionEndingNotice(int|string|null $tenantId): ?array
    {
        if ($tenantId === null) {
            return null;
        }

        $endDate = static::query()->whereKey($tenantId)->value('end_date');

        if ($endDate instanceof \DateTimeInterface) {
            $endDate = $endDate->format('Y-m-d');
        }

        if (! is_string($endDate) || $endDate === '') {
            return null;
        }

        $endDate = substr($endDate, 0, 10);
        $days = (int) today()->diffInDays(Carbon::parse($endDate)->startOfDay(), absolute: false);

        if ($days < 0 || $days > self::SUBSCRIPTION_NOTICE_DAYS) {
            return null;
        }

        return [
            'days' => $days,
            'end_date' => $endDate,
        ];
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
