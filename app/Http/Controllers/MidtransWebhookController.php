<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\Order;
use App\Services\MidtransSnapService;
use App\Services\OrderPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        MidtransSnapService $midtrans,
        OrderPaymentService $orderPayments,
    ): JsonResponse {
        if (! $midtrans->isConfigured()) {
            Log::error('Midtrans notification received without a configured server key.');

            return response()->json(['message' => 'Payment gateway is not configured.'], 503);
        }

        $notification = $request->validate([
            'order_id' => ['required', 'string', 'max:100'],
            'status_code' => ['required', 'numeric'],
            'gross_amount' => ['required', 'numeric'],
            'signature_key' => ['required', 'string', 'size:128'],
            'transaction_status' => ['required', 'string', 'max:30'],
            'fraud_status' => ['nullable', 'string', 'max:30'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
        ]);

        if (! $midtrans->hasValidNotificationSignature($notification)) {
            Log::warning('Midtrans notification signature validation failed.', [
                'order_id' => $notification['order_id'],
            ]);

            return response()->json(['message' => 'Invalid notification signature.'], 401);
        }

        $order = Order::query()
            ->where('kode_order', $notification['order_id'])
            ->first();

        if (! $order) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        $transactionStatus = $notification['transaction_status'];
        $isSuccessful = $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && ($notification['fraud_status'] ?? null) === 'accept');

        if ($isSuccessful) {
            if ($orderPayments->markAsPaid($order, $notification['transaction_id'] ?? null)) {
                AdminActivityLog::record(
                    action: 'order_paid',
                    subjectType: 'order',
                    subjectId: $order->id,
                    description: 'Midtrans mengonfirmasi pembayaran pesanan '.$order->kode_order.'.',
                );
            }
        } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'], true)) {
            $orderPayments->cancelUnpaid($order);
        }

        return response()->json(['message' => 'OK']);
    }
}
