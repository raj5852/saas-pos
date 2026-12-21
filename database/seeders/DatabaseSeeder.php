<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(SuperadminSeeder::class);

        $tenant = Tenant::query()->create([
            'name' => 'Demo Store',
            'end_date' => today()->addMonths(1),
        ]);

        User::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'admin',
            'email' => 'admin@admin.com',
            'password' => 'password123',
        ]);

        $this->callWith(SettingSeeder::class, ['tenantId' => $tenant->id]);
        $this->callWith(BrandSeeder::class, ['tenantId' => $tenant->id]);
        $this->callWith(CategorySeeder::class, ['tenantId' => $tenant->id]);
        $this->callWith(UnitSeeder::class, ['tenantId' => $tenant->id]);
        $this->callWith(CustomerSeeder::class, ['tenantId' => $tenant->id]);
        $this->callWith(SupplierSeeder::class, ['tenantId' => $tenant->id]);
        $this->callWith(OwnerSeeder::class, ['tenantId' => $tenant->id]);
        $this->callWith(AccountSeeder::class, ['tenantId' => $tenant->id]);
        $this->callWith(ProductSeeder::class, ['tenantId' => $tenant->id]);
        $this->callWith(ExpenseCategorySeeder::class, ['tenantId' => $tenant->id]);
        $this->callWith(ExpenseSeeder::class, ['tenantId' => $tenant->id]);
        $this->callWith(SaleSeeder::class, ['tenantId' => $tenant->id]);
    }
}
