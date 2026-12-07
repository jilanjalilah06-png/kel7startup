<?php

namespace App\Http\Controllers\Pembeli;

use App\Exceptions\PaymentGatewayException;
use App\Exceptions\ShippingRateException;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Order;
use App\Models\PriceOffer;
use App\Models\Product;
use App\Models\Voucher;
use App\Models\WalletTransaction;
use App\Services\BiteshipRateService;
use App\Services\MidtransSnapService;
use App\Services\OrderPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(
        Request $request,
        Product $product,
        BiteshipRateService $shippingRates,
        MidtransSnapService $midtrans,
    ): View {
        abort_unless($product->is_active && $product->approval_status === 'approved', 404);
        abort_if($product->seller_id === auth()->id(), 403, 'Kamu tidak bisa membeli barang milik sendiri.');
        abort_if($product->stok < 1, 422, 'Stok barang sedang habis.');

        $offer = null;
        if ($request->filled('offer_id')) {
            $offer = PriceOffer::whereKey($request->integer('offer_id'))
                ->where('buyer_id', auth()->id())->where('product_id', $product->id)
                ->where('status', 'diterima')->firstOrFail();
        }

        $qty = $offer ? $offer->qty : max(1, min((int) $request->query('qty', 1), $product->stok));
        abort_if($qty > $product->stok, 422, 'Stok tidak cukup untuk jumlah pada penawaran ini.');
        $hargaSatuan = (float) round($offer ? (float) $offer->harga_tawar : (float) $product->harga);
        $subtotal = $hargaSatuan * $qty;
        $addresses = $request->user()->addresses()->orderByDesc('is_default')->latest('id')->get();
        $selectedAddress = null;

        if ($request->filled('address_id')) {
            $selectedAddress = $request->user()->addresses()->findOrFail($request->integer('address_id'));
        } else {
            $selectedAddress = $addresses->firstWhere('is_default', true) ?? $addresses->first();
        }

        $rates = [];
        $shippingError = null;
        if ($selectedAddress) {
            try {
                $rates = $shippingRates->rates($product, $selectedAddress, $hargaSatuan, $qty);
            } catch (ShippingRateException $exception) {
                $shippingError = $exception->getMessage();
            }
        }

        $voucherCode = mb_strtoupper(trim((string) $request->query('voucher_code', '')));
        $voucher = null;
        $discount = 0.0;
        $voucherError = null;

        if ($voucherCode !== '') {
            $voucher = Voucher::query()->where('code', $voucherCode)->first();
            if (! $voucher || ! $voucher->isAvailableFor($subtotal)) {
                $voucher = null;
                $voucherError = 'Kode voucher tidak valid, belum aktif, sudah habis, atau belum memenuhi minimum belanja.';
            } else {
                $discount = $voucher->discountFor($subtotal);
            }
        }

        $selectedRateChoice = old('shipping_choice', $request->query('shipping_choice'));
        $selectedRate = collect($rates)->first(
            fn (array $rate): bool => $selectedRateChoice === $rate['company'].'|'.$rate['service_code'],
        ) ?? ($rates[0] ?? null);
        $selectedRateChoice = $selectedRate
            ? $selectedRate['company'].'|'.$selectedRate['service_code']
            : null;
        $ongkir = $selectedRate['price'] ?? 0;
        $total = $subtotal - $discount + $ongkir;

        return view('pembeli.checkout', compact(
            'product',
            'qty',
            'offer',
            'hargaSatuan',
            'subtotal',
            'addresses',
            'selectedAddress',
            'rates',
            'selectedRate',
            'selectedRateChoice',
            'shippingError',
            'voucherCode',
            'voucher',
            'voucherError',
            'discount',
            'ongkir',
            'total',
            'midtrans',
        ));
    }

    public function store(
        Request $request,
        Product $product,
        BiteshipRateService $shippingRates,
        MidtransSnapService $midtrans,
        OrderPaymentService $orderPayments,
    ): RedirectResponse {
        abort_unless($product->is_active && $product->approval_status === 'approved', 404);
        abort_if($product->seller_id === auth()->id(), 403, 'Kamu tidak bisa membeli barang milik sendiri.');

        $data = $request->validate([
            'qty' => "required|integer|min:1|max:{$product->stok}",
            'offer_id' => 'nullable|integer',
            'address_id' => 'required|integer',
            'shipping_choice' => 'required|string|max:120',
            'voucher_code' => 'nullable|string|max:40',
            'payment_method' => 'required|in:midtrans',
        ]);

        if (! $midtrans->isConfigured()) {
            return back()->withInput()->withErrors([
                'payment_method' => 'Midtrans belum dikonfigurasi. Hubungi admin sebelum membuat pesanan.',
            ]);
        }

        $address = $request->user()->addresses()->findOrFail($data['address_id']);
        $offer = null;
        if (! empty($data['offer_id'])) {
            $offer = PriceOffer::query()
                ->whereKey($data['offer_id'])
                ->where('buyer_id', $request->user()->id)
                ->where('product_id', $product->id)
                ->where('status', 'diterima')
                ->firstOrFail();
        }

        $hargaSatuan = (float) round($offer ? (float) $offer->harga_tawar : (float) $product->harga);

        try {
            $rates = $shippingRates->rates($product, $address, $hargaSatuan, (int) $data['qty']);
        } catch (ShippingRateException $exception) {
            return back()->withInput()->withErrors(['shipping' => $exception->getMessage()]);
        }

        $rateChoice = explode('|', $data['shipping_choice'], 2);
        $selectedRate = count($rateChoice) === 2
            ? collect($rates)->first(
                fn (array $rate): bool => $rate['company'] === $rateChoice[0]
                    && $rate['service_code'] === $rateChoice[1],
            )
            : null;

        if (! $selectedRate) {
            return back()->withInput()->withErrors([
                'shipping' => 'Opsi pengiriman sudah berubah. Pilih tarif terbaru sebelum melanjutkan.',
            ]);
        }

        $order = DB::transaction(function () use ($data, $product, $address, $selectedRate, $request) {
            $product = Product::lockForUpdate()->findOrFail($product->id);

            if ($product->stok < $data['qty']) {
                abort(422, 'Stok tidak cukup.');
            }

            $offer = null;
            if (! empty($data['offer_id'])) {
                $offer = PriceOffer::whereKey($data['offer_id'])->where('buyer_id', auth()->id())
                    ->where('product_id', $product->id)->where('status', 'diterima')->lockForUpdate()->firstOrFail();
                if ((int) $offer->qty !== (int) $data['qty']) {
                    abort(422, 'Jumlah barang tidak sesuai dengan penawaran yang diterima.');
                }
            }

            $hargaSatuan = (float) round($offer ? (float) $offer->harga_tawar : (float) $product->harga);
            $subtotal = $hargaSatuan * $data['qty'];
            $discount = 0.0;
            $voucher = null;

            if (filled($data['voucher_code'] ?? null)) {
                $voucher = Voucher::query()
                    ->where('code', mb_strtoupper(trim($data['voucher_code'])))
                    ->lockForUpdate()
                    ->first();

                if (! $voucher || ! $voucher->isAvailableFor($subtotal)) {
                    throw ValidationException::withMessages([
                        'voucher_code' => 'Voucher tidak valid atau tidak lagi tersedia.',
                    ]);
                }

                $discount = $voucher->discountFor($subtotal);
                $voucher->increment('used_count');
            }

            $ongkir = (int) $selectedRate['price'];
            $kodeOrder = 'RLP-'.strtoupper(Str::random(8));
            $alamatSnapshot = implode(', ', array_filter([
                $address->alamat,
                $address->kota,
                $address->provinsi,
                $address->kode_pos,
            ]));

            $order = Order::create([
                'kode_order' => $kodeOrder,
                'buyer_id' => $request->user()->id,
                'user_address_id' => $address->id,
                'subtotal' => $subtotal,
                'diskon' => $discount,
                'voucher_id' => $voucher?->id,
                'voucher_code' => $voucher?->code,
                'total' => max(0, $subtotal + $ongkir - $discount),
                'ongkir' => $ongkir,
                'alamat_kirim' => $alamatSnapshot,
                'nama_penerima' => $address->nama_penerima,
                'telepon_penerima' => $address->telepon_penerima,
                'latitude_kirim' => $address->latitude,
                'longitude_kirim' => $address->longitude,
                'kurir' => $selectedRate['company'],
                'layanan_kurir' => mb_substr($selectedRate['service_name'], 0, 80),
                'shipping_provider' => 'biteship',
                'payment_gateway' => 'midtrans',
                'payment_reference' => $kodeOrder,
                'status' => Order::STATUS_UNPAID,
            ]);

            $order->items()->create([
                'product_id' => $product->id,
                'seller_id' => $product->seller_id,
                'qty' => $data['qty'],
                'harga' => $hargaSatuan,
            ]);

            if ($offer) {
                $offer->update(['status' => 'digunakan']);
            }

            $product->decrement('stok', $data['qty']);

            return $order;
        });

        try {
            $transaction = $midtrans->createTransaction($order);
        } catch (PaymentGatewayException $exception) {
            $orderPayments->cancelUnpaid($order);

            return redirect()->route('pembeli.checkout', array_filter([
                'product' => $product,
                'address_id' => $address->id,
                'voucher_code' => $data['voucher_code'] ?? null,
            ]))->withInput()->withErrors(['payment_method' => $exception->getMessage()]);
        }

        $order->update([
            'midtrans_snap_token' => $transaction['token'],
            'midtrans_redirect_url' => $transaction['redirect_url'],
        ]);

        AdminActivityLog::record(
            action: 'order_created',
            subjectType: 'order',
            subjectId: $order->id,
            description: $request->user()->name." membuat pesanan {$order->kode_order}.",
        );

        return redirect()->route('pembeli.bayar', $order);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:unpaid,paid,shipped,completed'],
        ]);

        $ordersQuery = Order::where('buyer_id', auth()->id());

        if (isset($filters['status'])) {
            $ordersQuery->where('status', $filters['status']);
        }

        $orders = $ordersQuery
            ->with('items.product', 'sellerRating')
            ->latest()
            ->get();

        return view('pembeli.pesanan', [
            'orders' => $orders,
            'selectedStatus' => $filters['status'] ?? null,
        ]);
    }

    public function pay(Order $order): View
    {
        abort_unless($order->buyer_id === auth()->id(), 403);
        $order->load('items.product');

        return view('pembeli.bayar', compact('order'));
    }

    public function cancel(
        Order $order,
        MidtransSnapService $midtrans,
        OrderPaymentService $orderPayments,
    ): RedirectResponse {
        abort_unless($order->buyer_id === auth()->id(), 403);
        abort_unless($order->status === Order::STATUS_UNPAID, 422, 'Pesanan tidak bisa dibatalkan.');

        if ($order->midtrans_snap_token) {
            try {
                $midtrans->cancelTransaction($order);
            } catch (PaymentGatewayException $exception) {
                return back()->with('error', $exception->getMessage());
            }
        }

        abort_unless($orderPayments->cancelUnpaid($order), 422, 'Pesanan tidak bisa dibatalkan.');

        AdminActivityLog::record(
            action: 'order_cancelled',
            subjectType: 'order',
            subjectId: $order->id,
            description: auth()->user()->name." membatalkan pesanan {$order->kode_order}.",
        );

        return back()->with('success', 'Pesanan dibatalkan, stok dikembalikan.');
    }

    public function confirm(Order $order): RedirectResponse
    {
        abort_unless($order->buyer_id === auth()->id(), 403);
        abort_unless($order->status === Order::STATUS_SHIPPED, 422, 'Pesanan belum dikirim.');

        DB::transaction(function () use ($order) {
            $order->update(['status' => Order::STATUS_COMPLETED]);

            foreach ($order->items as $item) {
                $trx = WalletTransaction::where('order_id', $order->id)
                    ->where('tipe', 'sale_hold')
                    ->first();

                if ($trx) {
                    // Pindahkan: pending → available
                    $trx->wallet->decrement('saldo_pending', $trx->nominal);
                    $trx->wallet->increment('saldo_available', $trx->nominal);

                    WalletTransaction::create([
                        'wallet_id' => $trx->wallet_id,
                        'order_id' => $order->id,
                        'tipe' => 'release',
                        'nominal' => $trx->nominal,
                        'keterangan' => 'Dana dilepas, order selesai',
                    ]);
                }
            }
        });

        return back()->with('success', 'Terima kasih! Pesanan selesai.');
    }
}
