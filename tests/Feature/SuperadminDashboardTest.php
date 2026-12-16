<?php

use App\Filament\Superadmin\Pages\Dashboard;
use App\Models\SubscriptionHistory;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the superadmin dashboard totals subscription revenue from history', function () {
    $this->travelTo('2026-12-16');

    $superadmin = User::factory()->superadmin()->create();
    $karim = Tenant::query()->create(['name' => 'Karim Store']);
    $rahim = Tenant::query()->create(['name' => 'Rahim Store']);

    $karim->addSubscription(2, 200);

    $march = $rahim->addSubscription(1, 100);
    $march->created_at = '2026-03-01 12:00:00';
    $march->save();

    $lastYear = $karim->addSubscription(1, 50);
    $lastYear->created_at = '2025-06-01 12:00:00';
    $lastYear->save();

    expect(SubscriptionHistory::revenue(now()->startOfMonth(), now()->endOfMonth()))->toBe(400.0)
        ->and(SubscriptionHistory::revenue(now()->startOfYear(), now()->endOfYear()))->toBe(500.0)
        ->and(SubscriptionHistory::revenue())->toBe(550.0)
        ->and(SubscriptionHistory::monthlyRevenue(2026)[2])->toBe(100.0)
        ->and(SubscriptionHistory::monthlyRevenue(2026)[11])->toBe(400.0)
        ->and(SubscriptionHistory::monthlyRevenue(2026)[0])->toBe(0.0);

    $this->actingAs($superadmin)
        ->get(Dashboard::getUrl(panel: 'superadmin'))
        ->assertOk()
        ->assertSee('Subscription revenue')
        ->assertSee('This month')
        ->assertSee('This year')
        ->assertSee('Total revenue')
        ->assertSee('400.00')
        ->assertSee('500.00')
        ->assertSee('550.00')
        ->assertSee('Revenue this year');
});
