<?php

use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ViewRole;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

test('provisioning a tenant gives that shop its own owner role', function () {
    Permission::create(['name' => 'ViewAny:Product', 'guard_name' => 'web']);
    Permission::create(['name' => 'Create:Role', 'guard_name' => 'web']);

    $first = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
    ]);
    $second = Tenant::provision([
        'name' => 'Rahim Store',
        'admin_email' => 'rahim@shop.test',
        'admin_password' => 'secret-password',
    ]);

    $karim = User::query()->where('email', 'karim@shop.test')->first();
    $rahim = User::query()->where('email', 'rahim@shop.test')->first();

    setPermissionsTeamId($first->id);

    expect($karim->hasRole(Role::OWNER))->toBeTrue()
        ->and($rahim->hasRole(Role::OWNER))->toBeFalse();

    setPermissionsTeamId($second->id);
    $rahim->unsetRelation('roles');

    expect($rahim->hasRole(Role::OWNER))->toBeTrue();

    $ownerRoles = Role::query()->where('name', Role::OWNER)->orderBy('tenant_id')->get();

    expect($ownerRoles)->toHaveCount(2)
        ->and($ownerRoles->pluck('tenant_id')->all())->toBe([$first->id, $second->id])
        ->and($ownerRoles->first()->permissions->pluck('name')->all())->toEqualCanonicalizing([
            'ViewAny:Product',
            'Create:Role',
        ]);
});

test('a new role stays on this shop and its page opens', function () {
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

    expect($role->tenant_id)->toBe($tenant->id);

    $this->get('/user/shield/roles/create')->assertOk();

    $this->get(ViewRole::getUrl(['record' => $role], panel: 'user'))->assertOk();
});

test('two shops can each keep a role with the same name', function () {
    $first = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
    ]);
    $second = Tenant::provision([
        'name' => 'Rahim Store',
        'admin_email' => 'rahim@shop.test',
        'admin_password' => 'secret-password',
    ]);

    setPermissionsTeamId($first->id);
    Role::create(['name' => 'cashier', 'guard_name' => 'web']);

    setPermissionsTeamId($second->id);
    Role::create(['name' => 'cashier', 'guard_name' => 'web']);

    expect(Role::query()->where('name', 'cashier')->count())->toBe(2);
});

test('the owner role cannot be renamed or deleted', function () {
    $tenant = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
    ]);

    setPermissionsTeamId($tenant->id);
    $role = Role::findByName(Role::OWNER);
    $role->update(['name' => 'cashier']);

    expect($role->fresh()->name)->toBe(Role::OWNER);

    expect(fn () => $role->fresh()->delete())->toThrow(ValidationException::class);
    expect(Role::query()->where('name', Role::OWNER)->where('tenant_id', $tenant->id)->exists())->toBeTrue();
});

test('the roles list leaves out the owner role', function () {
    $tenant = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
    ]);
    $owner = User::query()->where('email', 'karim@shop.test')->first();
    $ownerRole = Role::query()->where('name', Role::OWNER)->where('tenant_id', $tenant->id)->first();

    $this->actingAs($owner);

    $cashier = new Role([
        'name' => 'cashier',
        'guard_name' => 'web',
    ]);
    $cashier->save();

    $this->get('/user/shield/roles')
        ->assertOk()
        ->assertSee('Cashier')
        ->assertDontSee(' Owner ');

    $this->get(EditRole::getUrl(['record' => $ownerRole], panel: 'user'))
        ->assertNotFound();

    $this->get(ViewRole::getUrl(['record' => $ownerRole], panel: 'user'))
        ->assertNotFound();
});

test('the role form hides the guard name and lists the pos page', function () {
    Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
    ]);
    $owner = User::query()->where('email', 'karim@shop.test')->first();

    $this->actingAs($owner)
        ->get('/user/shield/roles/create')
        ->assertOk()
        ->assertSee('POS')
        ->assertSee('Delete')
        ->assertDontSee('Guard Name')
        ->assertDontSee('Delete Any')
        ->assertDontSee('Force Delete')
        ->assertDontSee('Restore')
        ->assertDontSee('Replicate')
        ->assertDontSee('Reorder');

    $this->get('/user/shield/roles')
        ->assertOk()
        ->assertSee('fi-ta-header-cell-name')
        ->assertDontSee('fi-ta-header-cell-guard-name');
});

test('the shop owner can open roles and a staff user cannot', function () {
    $tenant = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
    ]);
    $owner = User::query()->where('email', 'karim@shop.test')->first();
    $staff = User::factory()->staff()->create([
        'tenant_id' => $tenant->id,
        'email' => 'staff@shop.test',
    ]);

    $this->get('/user/shield/roles')
        ->assertRedirect(route('filament.user.auth.login'));

    $this->actingAs($owner)
        ->get('/user/shield/roles')
        ->assertOk();

    $this->flushSession();

    $this->actingAs($staff)
        ->get('/user/shield/roles')
        ->assertForbidden();
});

test('an owner cannot open a role from another shop', function () {
    Tenant::provision([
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
    $secondTenantId = User::query()->where('email', 'rahim@shop.test')->value('tenant_id');

    setPermissionsTeamId($secondTenantId);
    $foreignRole = Role::create(['name' => 'cashier', 'guard_name' => 'web']);

    $this->actingAs($owner)
        ->get(EditRole::getUrl(['record' => $foreignRole], panel: 'user'))
        ->assertNotFound();
});
