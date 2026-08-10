<?php

declare(strict_types=1);

use App\Http\Controllers\StoreOrderController;
use App\Http\Middleware\SecureApiBody;
use Illuminate\Support\Facades\Route;

Route::post('/orders', StoreOrderController::class)->middleware(SecureApiBody::class);
