<?php

use Illuminate\Support\Facades\Route;
use App\SecureByDesign\Step01\OrderCentric\OrderController;
use App\SecureByDesign\Step01\CustomerCentric\OrderController
    as CustomerCentricOrderController;
use App\SecureByDesign\Step01\RestrictedCustomerCentric\OrderController
    as RestrictedCustomerCentricOrderController;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('step01/order-centric')
    ->middleware('auth.basic')
    ->group(function () {
        Route::get('/orders/{orderId}', [
            OrderController::class,
            'show',
        ])->whereNumber('orderId');

        Route::get('/orders/{orderId}/status', [
            OrderController::class,
            'status',
        ])->whereNumber('orderId');
    });

Route::prefix('step01/customer-centric')
    ->middleware('auth.basic')
    ->group(function () {
        Route::get('/orders/{orderId}', [
            CustomerCentricOrderController::class,
            'show',
        ])->whereNumber('orderId');

        Route::get('/orders/{orderId}/status', [
            CustomerCentricOrderController::class,
            'status',
        ])->whereNumber('orderId');
    });

Route::prefix('step01/restricted-customer-centric')
    ->middleware('auth.basic')
    ->group(function () {
        Route::get('/orders', [
            RestrictedCustomerCentricOrderController::class,
            'index',
        ]);

        Route::get('/orders/{orderId}', [
            RestrictedCustomerCentricOrderController::class,
            'show',
        ])->whereNumber('orderId');

        Route::get('/orders/{orderId}/status', [
            RestrictedCustomerCentricOrderController::class,
            'status',
        ])->whereNumber('orderId');

        Route::post('/orders/{orderId}/cancel', [
            RestrictedCustomerCentricOrderController::class,
            'cancel',
        ])->whereNumber('orderId');
    });