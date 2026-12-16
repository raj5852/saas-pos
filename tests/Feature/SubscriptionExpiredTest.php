<?php

use App\Filament\Superadmin\Pages\Dashboard as SuperadminDashboard;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an expired shop is sent to the renew page', function () {
    $this->travelTo('2026-12-11');

    $tenant = Tenant::query()->create([
        'name' => 'Karim Store',
        'end_date' => '2026-12-10',
    ]);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user)
        ->get('/user')
        ->assertRedirect(route('subscription.expired'));

    $this->actingAs($user)
        ->get(route('subscription.expired'))
        ->assertOk()
        ->assertSee('Subscription expired', false)
        ->assertSee('Your subscription has ended. Renew it to use the shop again.', false)
        ->assertSee('Ended on 10 December 2026', false)
        ->assertSee('Renew on WhatsApp', false)
        ->assertSee('+8801316288272', false)
        ->assertSee('https://wa.me/8801316288272', false)
        ->assertSee('Log out', false);
});

test('the shop dashboard warns when the subscription ends within seven days', function (?string $endDate, ?string $message) {
    $this->travelTo('2026-12-11');

    $tenant = Tenant::query()->create([
        'name' => 'Karim Store',
        'end_date' => $endDate,
    ]);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $response = $this->actingAs($user)->get('/user')->assertOk();

    if ($message === null) {
        $response->assertDontSee('Your subscription ends', false);

        return;
    }

    $response->assertSee($message, false)
        ->assertSee('Renew on WhatsApp', false)
        ->assertSee('https://wa.me/8801316288272', false);
})->with([
    'no end date' => [null, null],
    'ends in eight days' => ['2026-12-19', null],
    'ends in seven days' => ['2026-12-18', 'Your subscription ends in 7 days, on 18 December 2026.'],
    'ends tomorrow' => ['2026-12-12', 'Your subscription ends tomorrow, 12 December 2026.'],
    'ends today' => ['2026-12-11', 'Your subscription ends today, 11 December 2026.'],
]);

test('a shop can open the panel through the end date', function (?string $endDate) {
    $this->travelTo('2026-12-11');

    $tenant = Tenant::query()->create([
        'name' => 'Karim Store',
        'end_date' => $endDate,
    ]);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user)
        ->get('/user')
        ->assertOk()
        ->assertDontSee('Your subscription has ended. Renew it to use the shop again.', false);
})->with([
    'no end date' => [null],
    'ends today' => ['2026-12-11'],
]);

test('a guest is sent to the shop login from the renew page', function () {
    $this->get(route('subscription.expired'))
        ->assertRedirect(route('filament.user.auth.login'));
});

test('a current subscription leaves the renew page', function () {
    $this->travelTo('2026-12-11');

    $tenant = Tenant::query()->create([
        'name' => 'Karim Store',
        'end_date' => '2026-12-11',
    ]);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user)
        ->get(route('subscription.expired'))
        ->assertRedirect(route('filament.user.pages.dashboard'));
});

test('an expired shop can log out from the renew page', function () {
    $this->travelTo('2026-12-11');

    $tenant = Tenant::query()->create([
        'name' => 'Karim Store',
        'end_date' => '2026-12-10',
    ]);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user)
        ->post(route('filament.user.auth.logout'))
        ->assertRedirect();

    $this->assertGuest();

    $this->get('/user')->assertRedirect(route('filament.user.auth.login'));
});

test('the renew page uses the shop language', function () {
    $this->travelTo('2026-12-11');

    $tenant = Tenant::query()->create([
        'name' => 'Karim Store',
        'end_date' => '2026-12-10',
    ]);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $setting = new Setting([
        'company_name' => 'Karim Store',
        'locale' => 'bn',
    ]);
    $setting->tenant_id = $tenant->id;
    $setting->save();

    $this->actingAs($user)
        ->get(route('subscription.expired'))
        ->assertOk()
        ->assertSee('সাবস্ক্রিপশন শেষ', false)
        ->assertSee('আপনার সাবস্ক্রিপশন শেষ হয়ে গেছে। দোকান আবার ব্যবহার করতে এটি নবায়ন করুন।', false)
        ->assertSee('হোয়াটসঅ্যাপে নবায়ন করুন', false)
        ->assertSee('+8801316288272', false);
});

test('a superadmin impersonating an expired shop can leave from the renew page', function () {
    $this->travelTo('2026-12-11');

    $superadmin = User::factory()->superadmin()->create();
    $tenant = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'shop@karim.test',
        'admin_password' => 'password',
    ]);
    $tenant->update(['end_date' => '2026-12-10']);

    $this->actingAs($superadmin);
    $superadmin->impersonateShopUser($tenant->shopUser);

    $this->get('/user')
        ->assertRedirect(route('subscription.expired'));

    $this->get(route('subscription.expired'))
        ->assertOk()
        ->assertSee('Back to superadmin', false);

    $this->post(route('subscription.expired.leave'))
        ->assertRedirect(SuperadminDashboard::getUrl(panel: 'superadmin'));

    $this->assertAuthenticatedAs($superadmin);
});

test('a shop user cannot leave impersonation from the renew page', function () {
    $this->travelTo('2026-12-11');

    $tenant = Tenant::query()->create([
        'name' => 'Karim Store',
        'end_date' => '2026-12-10',
    ]);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user)
        ->post(route('subscription.expired.leave'))
        ->assertForbidden();
});
