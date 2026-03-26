<?php

namespace App\Http\Controllers\Gateway;

use App\Http\Controllers\Controller;
use App\Traits\Gateways\PixbankTrait;
use Illuminate\Http\Request;

class PixBankController extends Controller
{
    use PixbankTrait;

    public function callbackMethod(Request $request)
    {
        return self::webhookPixbank($request);
    }

    public function callbackMethodPayment(Request $request)
    {
        return self::webhookPixbank($request);
    }

    public function getQRCodePix(Request $request)
    {
        return self::requestQrcodePixbank($request);
    }

    public function consultStatusTransactionPix(Request $request)
    {
        return self::consultStatusTransactionPixbank($request);
    }
}
