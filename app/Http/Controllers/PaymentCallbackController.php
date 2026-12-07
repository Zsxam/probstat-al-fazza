<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\CheckoutService;

class PaymentCallbackController extends Controller
{
    protected $checkoutService;

    public function __construct(CheckoutService $checkoutService)
    {
        $this->checkoutService = $checkoutService;
    }

    public function receive(Request $request)
    {
        $serverKey = trim((string) config('midtrans.server_key'));

        $rawGrossAmount = (string) $request->input('gross_amount', '');
        $formattedGrossAmount = number_format((float) $rawGrossAmount, 2, '.', '');

        $hashedRaw = hash('sha512', $request->order_id . $request->status_code . $rawGrossAmount . $serverKey);
        $hashedFormatted = hash('sha512', $request->order_id . $request->status_code . $formattedGrossAmount . $serverKey);

        if (hash_equals($hashedRaw, (string) $request->signature_key) || hash_equals($hashedFormatted, (string) $request->signature_key)) {
            $this->checkoutService->handleMidtransCallback($request);
        } else {
            \Illuminate\Support\Facades\Log::error('Midtrans Signature Error', [
                'order_id' => $request->order_id,
                'status_code' => $request->status_code,
                'raw_gross_amount' => $rawGrossAmount,
                'expected_hash_raw' => $hashedRaw,
                'expected_hash_formatted' => $hashedFormatted,
                'received_signature' => $request->signature_key,
            ]);
        }

        return response()->json(['message' => 'Callback processed']);
    }
}
