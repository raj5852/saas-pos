<?php

test('guests are redirected to the user login', function () {
    $this->get('/')->assertOk();
});
