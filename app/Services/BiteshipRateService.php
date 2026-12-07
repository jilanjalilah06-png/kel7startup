<?php

namespace App\Services;

use App\Exceptions\ShippingRateException;
use App\Models\Product;
use App\Models\UserAddress;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BiteshipRateService
{
    /**
     * @return list<array{company: string, courier_name: string, service_code: string, service_name: string, price: int, duration: string, description: string}>
     */
    public function rates(Product $product, UserAddress $address, float $unitPrice, int $quantity): array
    {
        $apiKey = config('services.shipping.api_key');
        $baseUrl = rtrim((string) config('services.shipping.base_url'), '/');

        if (config('services.shipping.provider') !== 'biteship' || ! filled($apiKey) || $baseUrl === '') {
            throw new ShippingRateException('Layanan ongkir belum dikonfigurasi. Hubungi admin untuk mengaktifkan Biteship.');
        }

        $sellerProfile = $product->seller()->with('sellerProfile')->first()?->sellerProfile;

        if (! $sellerProfile || ! filled($sellerProfile->kode_pos) || ! filled($address->kode_pos)) {
            throw new ShippingRateException('Kode pos alamat toko dan alamat tujuan harus tersedia untuk menghitung ongkir.');
        }

        $payload = [
            'origin_postal_code' => (int) $sellerProfile->kode_pos,
            'destination_postal_code' => (int) $address->kode_pos,
            'couriers' => config('services.shipping.couriers'),
            'items' => [[
                'name' => $product->nama,
                'value' => (int) round($unitPrice),
                'weight' => max(1, (int) $product->berat),
                'quantity' => $quantity,
            ]],
        ];

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withHeaders(['Authorization' => 'Bearer '.$apiKey])
                ->timeout(15)
                ->post($baseUrl.'/v1/rates/couriers', $payload);
        } catch (ConnectionException $exception) {
            Log::warning('Biteship rate request could not connect.', [
                'product_id' => $product->id,
                'exception' => $exception::class,
            ]);

            throw new ShippingRateException('Tarif ongkir tidak dapat dimuat saat ini. Silakan coba beberapa saat lagi.', 0, $exception);
        }

        if (! $response->successful()) {
            Log::warning('Biteship rate request failed.', [
                'product_id' => $product->id,
                'status' => $response->status(),
            ]);

            throw new ShippingRateException('Tarif ongkir tidak dapat dimuat saat ini. Silakan coba beberapa saat lagi.');
        }

        $pricing = $response->json('pricing');

        if (! is_array($pricing)) {
            Log::warning('Biteship returned an invalid rate response.', [
                'product_id' => $product->id,
                'status' => $response->status(),
            ]);

            throw new ShippingRateException('Respons tarif ongkir tidak valid. Silakan coba lagi nanti.');
        }

        $rates = [];
        foreach ($pricing as $rate) {
            if (! is_array($rate)
                || ! filled($rate['company'] ?? null)
                || ! filled($rate['courier_service_code'] ?? null)
                || ! filled($rate['courier_service_name'] ?? null)
                || ! is_numeric($rate['price'] ?? null)
                || (float) $rate['price'] < 0) {
                continue;
            }

            $rates[] = [
                'company' => (string) $rate['company'],
                'courier_name' => (string) ($rate['courier_name'] ?? $rate['company']),
                'service_code' => (string) $rate['courier_service_code'],
                'service_name' => (string) $rate['courier_service_name'],
                'price' => (int) round((float) $rate['price']),
                'duration' => (string) ($rate['duration'] ?? ''),
                'description' => (string) ($rate['courier_description'] ?? $rate['description'] ?? ''),
            ];
        }

        return $rates;
    }
}
