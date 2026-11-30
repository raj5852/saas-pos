<?php

test('home redirects guests to the user login', function () {
    $this->get('/')->assertRedirect(route('filament.user.auth.login'));
});
