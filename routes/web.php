<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', function () {
    // // return view('welcome');
    // return redirect('/user/login');

    $uuid = Str::uuid();

    echo $uuid;
});
