<?php

test('home page shows pricing and features', function () {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSee('images/logo.jpg', false)
        ->assertSee('images/logo-png-for-fav.ico', false)
        ->assertSee('https://wa.me/8801316288272', false)
        ->assertSee(__('All-in-One POS – Everything Unlimited'), false)
        ->assertSee(__('Best Value'), false)
        ->assertSee(__('Subscribe on WhatsApp'), false)
        ->assertSee(__('Pay on WhatsApp for now (:number). You can cancel anytime. Payments are not refunded. Online payment may be added later.', ['number' => '+8801316288272']), false)
        ->assertSee(__('There is no online payment on this website yet. Message us on WhatsApp and we collect the fee there. Online payment may be added later.'), false)
        ->assertSee(__('Yes. You can cancel at any time. Money already paid is not refunded.'), false)
        ->assertDontSee('Secure payment', false)
        ->assertSee(__('Up to 5,000 products'), false)
        ->assertSee(__('One plan. Choose monthly, 6-month, or yearly billing.'), false)
        ->assertSee('৳2,610', false)
        ->assertSee('<link rel="canonical" href="'.route('home').'">', false)
        ->assertSee('<meta name="description" content="'.__('POS software for shops in Bangladesh. Sales, stock, purchases, dues, IMEI, and reports. Up to 5,000 products. One plan, no per-seat fees.').'">', false)
        ->assertSee('<meta property="og:title"', false)
        ->assertSee('application/ld+json', false)
        ->assertSee('FAQPage', false)
        ->assertSee('SoftwareApplication', false)
        ->assertDontSee('One unlimited plan', false)
        ->assertSee(__('Frequently asked questions'), false)
        ->assertSee(route('about'), false)
        ->assertSee('https://esolutionbangla.com/', false)
        ->assertSee('ESolution Bd', false)
        ->assertSee(__('A product of'), false)
        ->assertSee(route('privacy'), false)
        ->assertSee('data-whatsapp-support', false)
        ->assertSee(__('WhatsApp support'), false)
        ->assertSee(__('Send on WhatsApp'), false);
});

test('about and privacy pages stay in english', function () {
    $this->get(route('about'))
        ->assertOk()
        ->assertSee('About us', false)
        ->assertSee('https://esolutionbangla.com/', false)
        ->assertSee('ESolution Bd', false)
        ->assertSee('What we offer', false)
        ->assertSee('How subscription works', false)
        ->assertSee('There is no online checkout on this website yet.', false)
        ->assertSee('Money already paid is not refunded.', false)
        ->assertSee('Read our Privacy Policy', false)
        ->assertSee(route('privacy'), false)
        ->assertSee('+8801316288272', false)
        ->assertSee('https://wa.me/8801316288272', false);

    $this->withSession(['guest_locale' => 'bn'])
        ->get(route('privacy'))
        ->assertOk()
        ->assertSee('Privacy Policy', false)
        ->assertSee('There is no card payment on this website.', false)
        ->assertSee('Money already paid is not refunded.', false);
});

test('guest can switch locale to bangla on the home page', function () {
    $this->get(route('home'))->assertOk();

    $this->from(route('home'))
        ->get(route('guest.locale', 'bn'))
        ->assertRedirect(route('home'));

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('সেরা মূল্য', false)
        ->assertSee('হোয়াটসঅ্যাপে সাবস্ক্রাইব করুন', false)
        ->assertSee('পরিশোধিত টাকা ফেরত হয় না', false)
        ->assertSee('হোয়াটসঅ্যাপ সাপোর্ট', false)
        ->assertSee('বাংলাদেশের দোকানের POS সফটওয়্যার', false);
});
