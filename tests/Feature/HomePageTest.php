<?php

test('home page shows pricing and features', function () {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSee('images/logo-png-for-fav.ico', false)
        ->assertSee(__('All-in-One POS – Everything Unlimited'), false)
        ->assertSee(__('Best Value'), false)
        ->assertSee(__('Subscribe Now'), false)
        ->assertSee(__('Unlimited Products'), false)
        ->assertSee('৳2,610', false)
        ->assertSee(__('Frequently asked questions'), false);
});

test('guest can switch locale to bangla on the home page', function () {
    $this->get(route('home'))->assertOk();

    $this->from(route('home'))
        ->get(route('guest.locale', 'bn'))
        ->assertRedirect(route('home'));

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('সেরা মূল্য', false)
        ->assertSee('এখনই সাবস্ক্রাইব করুন', false);
});
