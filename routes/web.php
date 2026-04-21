<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => 'Wave Health PRO',
        'health' => url('/up'),
    ]);
});
