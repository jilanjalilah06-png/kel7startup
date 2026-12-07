<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MidtransSnapService
{
    public function isConfigured(): bool
    {
        return filled(config('services.midtrans.server_key'));
    }

    /**
     * @return array{token: string, redirect_url: string}
     */
    public function createTransaction(Order $order): array
    {
        $serverKey = config('services.midtrans.server_key');

        if (! filled($serverKey)) {
            throw new PaymentGatewayException('Midtrans belum dikonfigurasi. Hubungi admin sebelum membuat pesanan.');
        }

        $order->loadMissing(['buyer', 'items.product']);

        $items = [];
        foreach ($order->items as $item) {
            $items[] = [
                'id' => (string) $item->product_id,
                'price' => (int) round((float) $item->harga),
                'quantity' => (int) $item->qty,
                'name' => mb_substr($item->product?->nama ?? 'Barang preloved', 0, 50),
            ];
        }

        if ((int) $order->ongkir > 0) {
            $items[] = [
                'id' => 'shipping',
                'price' => (int) round((float) $order->ongkir),
                'quantity' => 1,
                'name' => mb_substr('Ongkir '.$order->layanan_kurir, 0, 50),
            ];
        }

        if ((int) $order->diskon > 0) {
            $items[] = [
                'id' => 'voucher',
                'price' => -((int) round((float) $order->diskon)),
                'quantity' => 1,
                'name' => mb_substr('Diskon voucher '.$order->voucher_code, 0, 50),
            ];
        }

        $payload = [
            'transaction_details' => [
                'order_id' => $order->kode_order,
                'gross_amount' => (int) round((float) $order->total),
            ],
            'credit_card' => ['secure' => true],
            'item_details' => $items,
            'customer_details' => [
                'first_name' => mb_substr($order->nama_penerima, 0, 50),
                'email' => $order->buyer->email,
                'phone' => $order->telepon_penerima,
            ],
        ];

        $isProduction = filter_var(config('services.midtrans.is_production'), FILTER_VALIDATE_BOOLEAN);
        $baseUrl = $isProduction
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withBasicAuth($serverKey, '')
                ->timeout(15)
                ->post($baseUrl.'/snap/v1/transactions', $payload);
        } catch (ConnectionException $exception) {
            Log::warning('Midtrans Snap transaction request could not connect.', [
                'order_id' => $order->id,
                'exception' => $exception::class,
            ]);

            throw new PaymentGatewayException('Pembayaran belum dapat dibuat. Silakan coba lagi.', 0, $exception);
        }

        if (! $response->successful()) {
            Log::warning('Midtrans Snap transaction request failed.', [
                'order_id' => $order->id,
                'status' => $response->status(),
            ]);

            throw new PaymentGatewayException('Pembayaran belum dapat dibuat. Silakan coba lagi.');
        }

        $token = $response->json('token');
        $redirectUrl = $response->json('redirect_url');
        $isProduction = filter_var(config('services.midtrans.is_production'), FILTER_VALIDATE_BOOLEAN);
        $expectedHost = $isProduction ? 'app.midtrans.com' : 'app.sandbox.midtrans.com';
        $redirectHost = is_string($redirectUrl) ? parse_url($redirectUrl, PHP_URL_HOST) : null;

        if (! is_string($token)
            || $token === ''
            || ! is_string($redirectUrl)
            || ! filter_var($redirectUrl, FILTER_VALIDATE_URL)
            || strtolower((string) $redirectHost) !== $expectedHost) {
            Log::warning('Midtrans returned an invalid Snap transaction response.', [
                'order_id' => $order->id,
                'status' => $response->status(),
            ]);

            throw new PaymentGatewayException('Respons pembayaran tidak valid. Silakan coba lagi.');
        }

        return ['token' => $token, 'redirect_url' => $redirectUrl];
    }

    public function cancelTransaction(Order $order): void
    {
        $serverKey = config('services.midtrans.server_key');

        if (! filled($serverKey)) {
            throw new PaymentGatewayException('Midtrans belum dikonfigurasi. Pesanan belum dapat dibatalkan.');
        }

        $isProduction = filter_var(config('services.midtrans.is_production'), FILTER_VALIDATE_BOOLEAN);
        $baseUrl = $isProduction
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        try {
            $response = Http::acceptJson()
                ->withBasicAuth($serverKey, '')
                ->timeout(15)
                ->post($baseUrl.'/v2/'.rawurlencode($order->kode_order).'/cancel');
        } catch (ConnectionException $exception) {
            Log::warning('Midtrans cancel request could not connect.', [
                'order_id' => $order->id,
                'exception' => $exception::class,
            ]);

            throw new PaymentGatewayException('Midtrans belum mengonfirmasi pembatalan. Pesanan tetap aktif.', 0, $exception);
        }

        if (! $response->successful()) {
            Log::warning('Midtrans cancel request failed.', [
                'order_id' => $order->id,
                'status' => $response->status(),
            ]);

            throw new PaymentGatewayException('Midtrans belum mengonfirmasi pembatalan. Pesanan tetap aktif.');
        }
    }

    /**
     * @param  array<string, mixed>  $notification
     */
    public function hasValidNotificationSignature(array $notification): bool
    {
        $serverKey = config('services.midtrans.server_key');
        $signature = $notification['signature_key'] ?? null;

        if (! is_string($serverKey) || $serverKey === '' || ! is_string($signature)) {
            return false;
        }

        $expectedSignature = hash(
            'sha512',
            $notification['order_id'].$notification['status_code'].$notification['gross_amount'].$serverKey,
        );

        return hash_equals($expectedSignature, $signature);
    }
}
