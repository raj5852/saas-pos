<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a missing page shows a way back home', function () {
    $this->get('/this-page-is-not-here')
        ->assertNotFound()
        ->assertSee(__('Page not found'))
        ->assertSee(__('This page does not exist or was moved.'))
        ->assertSee(__('Back to home'))
        ->assertSee(route('home'), false);
});

test('a forbidden page shows a way back home', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $this->get('/superadmin')
        ->assertForbidden()
        ->assertSee(__('Access denied'))
        ->assertSee(__('You do not have permission to open this page.'))
        ->assertSee(__('Back to home'))
        ->assertSee(route('home'), false);
});
