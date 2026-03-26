<?php

use App\Http\Controllers\Gateway\PixBankController;
use Illuminate\Support\Facades\Route;

Route::prefix('pixbank')
    ->group(function () {
        Route::post('qrcode-pix', [PixBankController::class, 'getQRCodePix']);
        Route::post('consult-status-transaction', [PixBankController::class, 'consultStatusTransactionPix']);
    });
