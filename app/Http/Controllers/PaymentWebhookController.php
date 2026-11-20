<?php

namespace App\Http\Controllers;

use App\Services\Booking\MidtransPaymentProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function handle(Request $request, MidtransPaymentProcessor $processor): JsonResponse
    {
        try {
            $result = $processor->process($request->all());

            return response()->json(['message' => $result['message']], $result['status']);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'Internal server error processing webhook: '.$exception->getMessage()], 500);
        }
    }
}
