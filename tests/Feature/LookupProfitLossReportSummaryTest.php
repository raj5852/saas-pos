<?php

use App\Ai\Tools\LookupProfitLossReportSummary;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Tools\Request;

uses(RefreshDatabase::class);

test('profit and loss lookup refuses a month after this month', function () {
    $this->travelTo('2026-03-15 10:00:00');

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $result = (new LookupProfitLossReportSummary)->handle(new Request([
        'month' => '2026-04',
    ]));

    expect($result)->toBe('A later month than this month cannot be chosen. Use Y-m, such as 2026-03.');
});

test('a staff user without profit and loss permission cannot read profit figures', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $staff = User::factory()->staff()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($staff);

    $result = (new LookupProfitLossReportSummary)->handle(new Request);

    expect($result)->toBe('This user cannot open Profit & Loss Report. Do not share Profit and Loss figures. Tell the user to ask the shop owner.');
});
