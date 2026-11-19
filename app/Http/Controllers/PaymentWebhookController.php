<?php

namespace App\Http\Controllers;

use App\Services\Booking\MidtransPaymentProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function handle(Request $request, MidtransPaymentProcessor $processor): JsonResponse
    {
        $result = $processor->process($request->all());

        return response()->json(['message' => $result['message']], $result['status']);
    }
}
