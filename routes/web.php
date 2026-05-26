<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'service' => 'notification-service',
    'status'  => 'ok',
    'docs'    => 'See README.md for API.',
]));
