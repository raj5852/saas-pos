<?php

use App\Filament\Pages\PromotionalSms;
use App\Filament\Pages\Schemas\PromotionalSmsForm;
use App\Models\Customer;
use App\Models\Setting;
use App\Models\SmsRecord;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BulkSmsBdGateway;
use App\Services\SmsPartCounter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function configureBulkSmsBdForTests(): void
{
    config([
        'services.bulksmsbd.url' => 'http://bulksmsbd.net/api/smsapi',
        'services.bulksmsbd.api_key' => 'test-api-key',
        'services.bulksmsbd.sender_id' => 'TESTID',
    ]);
}

test('promotional sms page shows balance customer picker message and send action', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $setting = Setting::current();
    $setting->sms_count = 250;
    $setting->save();

    Customer::query()->create([
        'name' => 'Walk-in Customer',
        'is_default' => true,
    ]);

    Customer::query()->create([
        'name' => 'Karim Mia',
        'phone' => '01711111111',
    ]);

    config(['app.env' => 'local']);

    $this->get(PromotionalSms::getUrl())
        ->assertSuccessful()
        ->assertSee('Promotional SMS')
        ->assertSee('Available SMS')
        ->assertSee('Customers')
        ->assertSee('SMS body')
        ->assertSee('Select all')
        ->assertSee('Send SMS')
        ->assertSee('250');

    $options = PromotionalSmsForm::customerOptions();

    expect($options)->toHaveCount(1)
        ->and($options)->toHaveKey(Customer::query()->where('name', 'Karim Mia')->value('uuid'));
});

test('promotional sms send calls bulksmsbd and decrements sms balance', function () {
    configureBulkSmsBdForTests();

    Http::fake([
        'bulksmsbd.net/api/smsapi' => Http::response(['response_code' => 202, 'success_message' => 'OK'], 200),
    ]);

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $setting = Setting::current();
    $setting->sms_count = 5;
    $setting->save();

    $customer = Customer::query()->create([
        'name' => 'Karim Mia',
        'phone' => '01711111111',
    ]);

    Livewire::test(PromotionalSms::class)
        ->fillForm([
            'customer_ids' => [$customer->uuid],
            'body' => 'Eid sale — visit our shop today!',
        ])
        ->call('send')
        ->assertNotified()
        ->assertFormSet([
            'customer_ids' => [],
            'body' => '',
        ]);

    Http::assertSent(function ($request): bool {
        return $request->url() === 'http://bulksmsbd.net/api/smsapi'
            && $request['api_key'] === 'test-api-key'
            && $request['senderid'] === 'TESTID'
            && $request['number'] === '8801711111111'
            && $request['message'] === 'Eid sale — visit our shop today!';
    });

    expect((int) Setting::current()->fresh()->sms_count)->toBe(4);

    $record = SmsRecord::query()->first();

    expect($record)->not->toBeNull()
        ->and($record->customer_id)->toBe($customer->id)
        ->and($record->body)->toBe('Eid sale — visit our shop today!')
        ->and($record->tenant_id)->toBe($tenant->id);
});

test('promotional sms send refuses when sms balance is too low', function () {
    configureBulkSmsBdForTests();

    Http::fake();

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    Setting::current()->update(['sms_count' => 0]);

    $customer = Customer::query()->create([
        'name' => 'Karim Mia',
        'phone' => '01711111111',
    ]);

    Livewire::test(PromotionalSms::class)
        ->fillForm([
            'customer_ids' => [$customer->uuid],
            'body' => 'Hello',
        ])
        ->call('send')
        ->assertHasFormErrors(['customer_ids']);

    Http::assertNothingSent();

    expect(SmsRecord::query()->count())->toBe(0);
});

test('promotional sms select all fills every eligible customer', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    Customer::query()->create([
        'name' => 'Karim Mia',
        'phone' => '01711111111',
    ]);

    Customer::query()->create([
        'name' => 'Rahim Ahmed',
        'phone' => '01822222222',
    ]);

    Customer::query()->create([
        'name' => 'No Phone',
        'phone' => null,
    ]);

    $eligible = PromotionalSmsForm::eligibleCustomerUuids();

    expect($eligible)->toHaveCount(2);

    Livewire::test(PromotionalSms::class)
        ->call('selectAllCustomers')
        ->assertFormSet([
            'customer_ids' => $eligible,
        ])
        ->assertNotified();
});

test('bangladesh phone numbers normalize for bulksmsbd', function () {
    expect(BulkSmsBdGateway::normalizeBangladeshMsisdn('01711111111'))->toBe('8801711111111')
        ->and(BulkSmsBdGateway::commaSeparatedNumbers(['01711111111', '8801822222222']))->toBe('8801711111111,8801822222222');
});

test('sms part counter follows bulksmsbd gsm and unicode limits', function () {
    expect(SmsPartCounter::partsForMessage(''))->toBe(0)
        ->and(SmsPartCounter::partsForMessage(str_repeat('a', 160)))->toBe(1)
        ->and(SmsPartCounter::partsForMessage(str_repeat('a', 161)))->toBe(2)
        ->and(SmsPartCounter::partsForMessage(str_repeat(' ব', 35)))->toBe(1)
        ->and(SmsPartCounter::partsForMessage(str_repeat('া', 71)))->toBe(2)
        ->and(SmsPartCounter::totalCreditsForSend(str_repeat('a', 161), 3))->toBe(6)
        ->and(SmsPartCounter::hint('', 0))->toBe('—')
        ->and(SmsPartCounter::hint('Hello', 0))->toBe('1')
        ->and(SmsPartCounter::hint('Hello', 2))->toBe('2')
        ->and(SmsPartCounter::containsEmoji('Hello'))->toBeFalse()
        ->and(SmsPartCounter::containsEmoji('Sale 🎉'))->toBeTrue();
});

test('promotional sms rejects emoji in the message body', function () {
    configureBulkSmsBdForTests();

    Http::fake();

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    Setting::current()->update(['sms_count' => 10]);

    $customer = Customer::query()->create([
        'name' => 'Karim Mia',
        'phone' => '01711111111',
    ]);

    Livewire::test(PromotionalSms::class)
        ->fillForm([
            'customer_ids' => [$customer->uuid],
            'body' => 'Eid sale 🎉',
        ])
        ->call('send')
        ->assertHasFormErrors(['body']);

    Http::assertNothingSent();
    expect(SmsRecord::query()->count())->toBe(0);
});
