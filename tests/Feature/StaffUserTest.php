<?php

use App\Filament\Pages\Pos;
use App\Filament\Pages\Sales;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

test('the shop owner can add a staff user with a shop role', function () {
    $tenant = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
    ]);
    $owner = User::query()->where('email', 'karim@shop.test')->first();

    $this->actingAs($owner);

    $role = new Role([
        'name' => 'cashier',
        'guard_name' => 'web',
    ]);
    $role->save();

    $staff = User::createStaff('Rahim', 'rahim@shop.test', 'secret-password', $role->id);

    setPermissionsTeamId($tenant->id);
    $staff->unsetRelation('roles');

    expect($staff->tenant_id)->toBe($tenant->id)
        ->and($staff->is_superadmin)->toBeFalse()
        ->and($staff->hasRole('cashier'))->toBeTrue()
        ->and($staff->hasRole(Role::OWNER))->toBeFalse();

    $this->get('/user/staff')->assertOk();

    $this->get(EditUser::getUrl(['record' => $staff], panel: 'user'))->assertOk();

    $this->get(EditUser::getUrl(['record' => $owner], panel: 'user'))->assertForbidden();
});

test('the owner role cannot be assigned from staff', function () {
    Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
    ]);
    $owner = User::query()->where('email', 'karim@shop.test')->first();
    $ownerRole = Role::query()->where('name', Role::OWNER)->where('tenant_id', $owner->tenant_id)->first();

    $this->actingAs($owner);

    expect(fn () => User::createStaff('Rahim', 'rahim@shop.test', 'secret-password', $ownerRole->id))
        ->toThrow(ValidationException::class);

    expect(User::query()->where('email', 'rahim@shop.test')->exists())->toBeFalse();
});

test('a staff user cannot take a role from another shop', function () {
    Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
    ]);
    $other = Tenant::provision([
        'name' => 'Rahim Store',
        'admin_email' => 'rahim@shop.test',
        'admin_password' => 'secret-password',
    ]);
    $owner = User::query()->where('email', 'karim@shop.test')->first();

    $this->actingAs(User::query()->where('email', 'rahim@shop.test')->first());

    $foreignRole = new Role([
        'name' => 'cashier',
        'guard_name' => 'web',
    ]);
    $foreignRole->save();

    expect($foreignRole->tenant_id)->toBe($other->id);

    $this->actingAs($owner);

    expect(fn () => User::createStaff('Staff', 'staff@shop.test', 'secret-password', $foreignRole->id))
        ->toThrow(ValidationException::class);

    expect(User::query()->where('email', 'staff@shop.test')->exists())->toBeFalse();
});

test('a cashier cannot open staff and another shop user is hidden', function () {
    $first = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
    ]);
    Tenant::provision([
        'name' => 'Rahim Store',
        'admin_email' => 'rahim@shop.test',
        'admin_password' => 'secret-password',
    ]);
    $owner = User::query()->where('email', 'karim@shop.test')->first();
    $otherOwner = User::query()->where('email', 'rahim@shop.test')->first();

    $this->actingAs($owner);

    $role = new Role([
        'name' => 'cashier',
        'guard_name' => 'web',
    ]);
    $role->save();
    $cashier = User::createStaff('Cashier', 'cashier@shop.test', 'secret-password', $role->id);

    expect($role->tenant_id)->toBe($first->id);

    $this->flushSession();

    $this->actingAs($cashier)
        ->get('/user/staff')
        ->assertForbidden();

    $this->flushSession();

    $this->actingAs($owner)
        ->get(EditUser::getUrl(['record' => $otherOwner], panel: 'user'))
        ->assertNotFound();
});

test('the shop owner opens the dashboard', function () {
    Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
    ]);
    $owner = User::query()->where('email', 'karim@shop.test')->first();

    $this->actingAs($owner)
        ->get('/user')
        ->assertOk();
});

test('a cashier with only pos opens the pos page', function () {
    $staff = staffWithPermission('View:Pos');

    $this->actingAs($staff)
        ->get('/user')
        ->assertRedirect(Pos::getUrl(panel: 'user'));
});

test('a staff user with another page opens that page', function () {
    $staff = staffWithPermission('View:Sales');

    $this->actingAs($staff)
        ->get('/user')
        ->assertRedirect(Sales::getUrl(panel: 'user'));
});

test('a staff user with only products opens the product list', function () {
    $staff = staffWithPermission('ViewAny:Product');

    $this->actingAs($staff)
        ->get('/user')
        ->assertRedirect(ProductResource::getUrl('index', panel: 'user'));
});

function staffWithPermission(string $permission): User
{
    $tenant = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
    ]);
    $owner = User::query()->where('email', 'karim@shop.test')->first();

    test()->actingAs($owner);

    $role = new Role([
        'name' => 'cashier',
        'guard_name' => 'web',
    ]);
    $role->save();
    $staff = User::createStaff('Cashier', 'cashier@shop.test', 'secret-password', $role->id);

    setPermissionsTeamId($tenant->id);
    $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));

    test()->flushSession();

    return $staff;
}
