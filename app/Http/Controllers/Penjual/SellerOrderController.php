<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SellerOrderController extends Controller
{
    public function index()
    {
        $orders = Order::where('status', '!=', Order::STATUS_UNPAID)
            ->whereHas('items', fn ($q) => $q->where('seller_id', auth()->id()))
            ->with(['items' => fn ($q) => $q->where('seller_id', auth()->id()), 'items.product', 'buyer'])
            ->latest()
            ->get();

        return view('penjual.pesanan', compact('orders'));
    }

    /** Input resi → status SHIPPED + catat BARANG KELUAR */
    public function inputResi(Request $request, Order $order)
    {
        // Pastikan order ini benar-benar milik saya (ada item saya di dalamnya)
        abort_unless($order->items()->where('seller_id', auth()->id())->exists(), 403);
        abort_unless($order->status === Order::STATUS_PAID, 422, 'Pesanan belum dibayar.');

        $data = $request->validate(['no_resi' => 'required|string|max:50', 'kurir' => 'nullable|in:JNE,J&T']);

        DB::transaction(function () use ($order, $data) {
            $order->update([
                'status' => Order::STATUS_SHIPPED,
                'no_resi' => $data['no_resi'],
                'kurir' => $data['kurir'] ?? $order->kurir,
                'status_pengiriman' => 'dikirim',
                'url_lacak' => ($data['kurir'] ?? $order->kurir) === 'JNE' ? 'https://www.jne.co.id' : 'https://jet.co.id/track',
            ]);

            foreach ($order->items as $item) {
                StockMovement::create([
                    'product_id' => $item->product_id,
                    'tipe' => 'keluar',
                    'qty' => $item->qty,
                    'referensi' => $order->kode_order,
                    'catatan' => 'Dikirim, resi '.$data['no_resi'],
                ]);
            }
        });

        return back()->with('success', 'Pesanan ditandai dikirim.');
    }
}
