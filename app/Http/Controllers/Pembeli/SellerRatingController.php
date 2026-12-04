<?php

namespace App\Http\Controllers\Pembeli;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SellerRatingController extends Controller
{
    public function store(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->buyer_id === $request->user()->id, 403);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'review' => ['nullable', 'string', 'max:1000'],
        ]);

        $buyerId = $request->user()->id;
        $created = DB::transaction(function () use ($buyerId, $order, $validated): bool {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedOrder->buyer_id === $buyerId, 403);
            abort_unless($lockedOrder->status === Order::STATUS_COMPLETED, 422, 'Pesanan harus selesai sebelum toko diberi rating.');

            if ($lockedOrder->sellerRating()->exists()) {
                return false;
            }

            $sellerIds = $lockedOrder->items()->distinct()->pluck('seller_id');
            abort_unless($sellerIds->count() === 1, 422, 'Rating hanya dapat diberikan untuk pesanan dari satu toko.');

            $sellerId = (int) $sellerIds->first();
            abort_unless($sellerId !== $buyerId, 403);

            $lockedOrder->sellerRating()->create([
                'seller_id' => $sellerId,
                'buyer_id' => $buyerId,
                'rating' => $validated['rating'],
                'review' => $validated['review'] ?? null,
            ]);

            return true;
        });

        return back()->with(
            $created ? 'success' : 'error',
            $created ? 'Terima kasih, rating toko berhasil dikirim.' : 'Kamu sudah memberikan rating untuk pesanan ini.'
        );
    }
}
