<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'application' => 'Portal Monitoring Bea Cukai & IT Inventory Ekspor',
    'api' => '/api/v1',
]));
