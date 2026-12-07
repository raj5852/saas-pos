<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\OrderSmsTemplate;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(int $tenantId): void
    {
        if (Setting::query()->withoutGlobalScopes()->where('tenant_id', $tenantId)->exists()) {
            return;
        }

        $setting = new Setting([
            'company_name' => 'Demo Store',
            'email' => 'shop@demo.test',
            'phone' => '01712-448190',
            'address' => 'Station Road, Faridpur',
            'currency' => 'BDT',
            'low_stock_quantity' => 10,
            'order_sms_template' => OrderSmsTemplate::defaultTemplate(),
        ]);
        $setting->tenant_id = $tenantId;
        $setting->save();
    }
}
