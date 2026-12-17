<?php

test('the shop login page can be installed as an app', function () {
    $this->get(route('filament.user.auth.login'))
        ->assertOk()
        ->assertSee('rel="manifest"', false)
        ->assertSee('manifest.json', false)
        ->assertSee('content="POS"', false)
        ->assertSee('content="#3b4a75"', false)
        ->assertSee('serviceWorker.register', false)
        ->assertSee('<script data-navigate-once>', false);
});

test('the superadmin login page is not installable', function () {
    $this->get(route('filament.superadmin.auth.login'))
        ->assertOk()
        ->assertDontSee('rel="manifest"', false)
        ->assertDontSee('serviceWorker.register', false);
});

test('the offline page says there is no internet connection', function () {
    $page = (string) file_get_contents(public_path('offline.html'));

    expect($page)->toContain('No internet connection');
});

test('the installed app opens the shop panel', function () {
    $manifest = json_decode((string) file_get_contents(public_path('manifest.json')), true);

    expect($manifest['start_url'])->toBe('/user')
        ->and($manifest['name'])->toBe('POS')
        ->and($manifest['short_name'])->toBe('POS')
        ->and($manifest['display'])->toBe('standalone');
});
