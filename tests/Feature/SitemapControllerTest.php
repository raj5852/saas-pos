<?php

test('sitemap lists the public marketing pages', function () {
    $response = $this->get(route('sitemap'));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee(route('home'), false)
        ->assertSee(route('about'), false)
        ->assertSee(route('privacy'), false)
        ->assertDontSee('/user', false);
});

test('robots.txt points crawlers at the sitemap and hides shop panels', function () {
    $response = $this->get(route('robots'));

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('Sitemap: '.route('sitemap'), false)
        ->assertSee('Disallow: /user', false)
        ->assertSee('Disallow: /superadmin', false)
        ->assertSee('Allow: /', false);
});
