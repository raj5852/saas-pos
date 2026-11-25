<?php

test('guests are redirected to the user login', function () {
    $this->get('/')->assertRedirect(route('filament.user.auth.login'));
});
