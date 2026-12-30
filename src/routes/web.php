<?php

use Illuminate\Support\Facades\Route;
use App\SecureByDesign\Step01\OrderCentric\OrderController;
use App\SecureByDesign\Step01\CustomerCentric\OrderController
    as CustomerCentricOrderController;
use App\SecureByDesign\Step01\RestrictedCustomerCentric\OrderController
    as RestrictedCustomerCentricOrderController;
use App\SecureByDesign\Step02\SharedCustomerModel\OrderController
    as SharedCustomerOrderController;
use App\SecureByDesign\Step02\BoundedContext\Ordering\OrderController
    as BoundedContextOrderController;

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

Route::prefix('step02/shared-customer-model')
    ->middleware('auth.basic')
    ->group(function () {
        Route::post('/orders/{orderType}', [
            SharedCustomerOrderController::class,
            'store',
        ])->whereIn('orderType', [
            'normal',
            'reservation',
            'subscription',
            'reorder',
        ]);
    });

Route::prefix('step02/bounded-context')
    ->middleware('auth.basic')
    ->group(function () {
        Route::post('/orders/{orderType}', [
            BoundedContextOrderController::class,
            'store',
        ])->whereIn('orderType', [
            'normal',
            'reservation',
            'subscription',
            'reorder',
        ]);
    });

Route::post(
    '/step03/validation/controller-only/orders',
    \App\SecureByDesign\Step03\Validation\ControllerOnly\OrderController::class
);

Route::post(
    '/step03/validation/business-validation/orders',
    \App\SecureByDesign\Step03\Validation\BusinessValidation\OrderController::class
);