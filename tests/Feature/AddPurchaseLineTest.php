<?php

test('home page is available to guests', function () {
    $this->get('/')->assertOk();
});
