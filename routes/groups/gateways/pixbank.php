<?php

use App\Http\Controllers\Gateway\PixBankController;
use Illuminate\Support\Facades\Route;

Route::prefix('pixbank')
    ->group(function () {
        Route::post('callback', [PixBankController::class, 'callbackMethod']);
        Route::post('payment', [PixBankController::class, 'callbackMethodPayment']);
    });
