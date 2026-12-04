<?php

namespace App\Http\Controllers\Pembeli;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Order;
use App\Models\PriceOffer;
use App\Models\Product;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    /** Halaman checkout: pilih qty + isi alamat */
    public function create(Request $request, Product $product)
    {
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
        $hargaSatuan = $offer ? (float) $offer->harga_tawar : (float) $product->harga;
        $ongkir = 10000; // estimasi sementara; tarif live menunggu kredensial API kurir

        return view('pembeli.checkout', compact('product', 'qty', 'ongkir', 'offer', 'hargaSatuan'));
    }

    /** Simpan order (status: unpaid) + RESERVASI stok */
    public function store(Request $request, Product $product)
    {
        abort_unless($product->is_active && $product->approval_status === 'approved', 404);
        abort_if($product->seller_id === auth()->id(), 403, 'Kamu tidak bisa membeli barang milik sendiri.');

        $data = $request->validate([
            'qty' => "required|integer|min:1|max:{$product->stok}",
            'offer_id' => 'nullable|integer',
            'nama_penerima' => 'required|string|max:120',
            'telepon_penerima' => 'required|string|max:30',
            'alamat_kirim' => 'required|string|min:10',
            'latitude_kirim' => 'nullable|numeric|between:-90,90',
            'longitude_kirim' => 'nullable|numeric|between:-180,180',
            'kurir' => 'required|in:JNE,J&T',
            'layanan_kurir' => 'nullable|string|max:80',
        ]);

        // DB::transaction = jika ada satu langkah gagal,
        // SEMUA langkah dibatalkan (rollback). Data tidak setengah jadi.
        $order = DB::transaction(function () use ($data, $product) {
            // lockForUpdate = kunci baris produk agar 2 pembeli
            // tidak bisa membeli stok yang sama bersamaan
            $product = Product::lockForUpdate()->findOrFail($product->id);

            if ($product->stok < $data['qty']) {
                abort(400, 'Stok tidak cukup.');
            }

            $offer = null;
            if (! empty($data['offer_id'])) {
                $offer = PriceOffer::whereKey($data['offer_id'])->where('buyer_id', auth()->id())
                    ->where('product_id', $product->id)->where('status', 'diterima')->lockForUpdate()->firstOrFail();
                if ((int) $offer->qty !== (int) $data['qty']) {
                    abort(422, 'Jumlah barang tidak sesuai dengan penawaran yang diterima.');
                }
            }
            $hargaSatuan = $offer ? (float) $offer->harga_tawar : (float) $product->harga;
            $subtotal = $hargaSatuan * $data['qty'];
            $ongkir = 10000; // placeholder estimasi, bukan tarif real-time

            $order = Order::create([
                'kode_order' => 'RLP-'.strtoupper(Str::random(8)),
                'buyer_id' => auth()->id(),
                'total' => $subtotal + $ongkir,
                'ongkir' => $ongkir,
                'alamat_kirim' => $data['alamat_kirim'],
                'nama_penerima' => $data['nama_penerima'],
                'telepon_penerima' => $data['telepon_penerima'],
                'latitude_kirim' => $data['latitude_kirim'] ?? null,
                'longitude_kirim' => $data['longitude_kirim'] ?? null,
                'kurir' => $data['kurir'],
                'layanan_kurir' => $data['layanan_kurir'] ?? null,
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

            // Stok langsung dikurangi = RESERVASI.
            // Jika dibatalkan, stok dikembalikan.
            $product->decrement('stok', $data['qty']);

            return $order;
        });

        AdminActivityLog::record(
            action: 'order_created',
            subjectType: 'order',
            subjectId: $order->id,
            description: auth()->user()->name." membuat pesanan {$order->kode_order}.",
        );

        return redirect()->route('pembeli.bayar', $order);
    }

    /** Daftar pesanan saya */
    public function index(Request $request)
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

    /** Halaman pembayaran (SIMULASI — nanti diganti Midtrans/Xendit) */
    public function pay(Order $order)
    {
        abort_unless($order->buyer_id === auth()->id(), 403);
        $order->load('items.product');

        return view('pembeli.bayar', compact('order'));
    }

    /**
     * Simulasi pembayaran sukses.
     * Di produksi: ini adalah WEBHOOK dari payment gateway.
     */
    public function processPayment(Order $order)
    {
        abort_unless($order->buyer_id === auth()->id(), 403);
        abort_unless($order->status === Order::STATUS_UNPAID, 422, 'Pesanan tidak bisa dibayar.');

        DB::transaction(function () use ($order) {
            $order->update([
                'status' => Order::STATUS_PAID,
                'paid_at' => now(),
            ]);

            foreach ($order->items as $item) {
                $subtotal = $item->harga * $item->qty;
                $komisi = $subtotal * 0.05; // komisi platform 5%
                $sellerGet = $subtotal - $komisi;

                // Dompet penjual dibuat jika belum ada
                $wallet = Wallet::firstOrCreate(['user_id' => $item->seller_id]);

                // Dana MASIH DITAHAN (escrow), belum bisa ditarik
                $wallet->increment('saldo_pending', $sellerGet);

                WalletTransaction::create([
                    'wallet_id' => $wallet->id,
                    'order_id' => $order->id,
                    'tipe' => 'sale_hold',
                    'nominal' => $sellerGet,
                    'keterangan' => 'Escrow order '.$order->kode_order.' (komisi 5% dipotong)',
                ]);
            }
        });
        AdminActivityLog::record(
            action: 'order_paid',
            subjectType: 'order',
            subjectId: $order->id,
            description: auth()->user()->name." melakukan pembayaran pesanan {$order->kode_order}.",
        );

        return redirect()->route('pembeli.pesanan')
            ->with('success', 'Pembayaran berhasil! Penjual akan mengemas pesananmu.');
    }

    /** Batalkan order unpaid → stok dikembalikan */
    public function cancel(Order $order)
    {
        abort_unless($order->buyer_id === auth()->id(), 403);
        abort_unless($order->status === Order::STATUS_UNPAID, 422);

        DB::transaction(function () use ($order) {
            $order->update(['status' => Order::STATUS_CANCELLED]);
            foreach ($order->items as $item) {
                Product::find($item->product_id)->increment('stok', $item->qty);
            }
        });
        AdminActivityLog::record(
            action: 'order_cancelled',
            subjectType: 'order',
            subjectId: $order->id,
            description: auth()->user()->name." membatalkan pesanan {$order->kode_order}.",
        );

        return back()->with('success', 'Pesanan dibatalkan, stok dikembalikan.');
    }

    /** Barang diterima → escrow DILEPAS ke saldo penjual */
    public function confirm(Order $order)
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
