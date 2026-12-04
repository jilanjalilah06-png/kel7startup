<?php

namespace App\Http\Controllers\Pembeli;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\PriceOffer;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PriceOfferController extends Controller
{
    public function index()
    {
        $offers = PriceOffer::with(['product', 'seller.sellerProfile'])
            ->where('buyer_id', auth()->id())->latest()->paginate(12);

        return view('pembeli.penawaran', compact('offers'));
    }

    public function store(Request $request, Product $product)
    {
        abort_unless($product->is_active && $product->approval_status === 'approved' && $product->stok > 0, 404);
        abort_if($product->seller_id === auth()->id(), 403, 'Kamu tidak bisa menawar barang sendiri.');

        $data = $request->validate([
            'harga_tawar' => ['required', 'numeric', 'min:1000'],
            'qty' => ['required', 'integer', 'min:1', 'max:'.$product->stok],
            'pesan' => ['nullable', 'string', 'max:500'],
        ], ['harga_tawar.lt' => 'Harga tawaran harus lebih rendah dari harga yang dipasang penjual.']);

        if ((float) $data['harga_tawar'] >= (float) $product->harga) {
            return back()->withErrors(['harga_tawar' => 'Harga tawaran harus lebih rendah dari harga yang dipasang penjual.'])->withInput();
        }

        $conversation = DB::transaction(function () use ($data, $product): Conversation {
            PriceOffer::create([
                'product_id' => $product->id,
                'buyer_id' => auth()->id(),
                'seller_id' => $product->seller_id,
                'harga_tawar' => $data['harga_tawar'],
                'qty' => $data['qty'],
                'pesan' => $data['pesan'] ?? null,
                'berlaku_sampai' => now()->addDays(3),
            ]);

            $conversation = Conversation::query()->firstOrCreate([
                'product_id' => $product->id,
                'buyer_id' => auth()->id(),
                'seller_id' => $product->seller_id,
            ]);

            if ($conversation->hidden_by_buyer_at !== null) {
                $conversation->forceFill(['hidden_by_buyer_at' => null]);
            }

            if (! $conversation->isBlocked()) {
                $body = sprintf(
                    'Hai, saya mengajukan tawaran Rp%s untuk %s barang %s.',
                    number_format((float) $data['harga_tawar'], 0, ',', '.'),
                    $data['qty'],
                    $product->nama,
                );

                if (filled($data['pesan'] ?? null)) {
                    $body .= "\n\nPesan: ".$data['pesan'];
                }

                $conversation->messages()->create([
                    'sender_id' => auth()->id(),
                    'body' => $body,
                ]);
                $conversation->touch();
            }

            $conversation->save();

            return $conversation;
        });

        $message = $conversation->isBlocked()
            ? 'Penawaran terkirim, tetapi chat dengan toko sedang diblokir.'
            : 'Penawaran terkirim dan chat dengan toko sudah dibuka.';

        return to_route('chats.show', $conversation)->with('success', $message);
    }

    public function cancel(PriceOffer $offer)
    {
        abort_unless($offer->buyer_id === auth()->id(), 403);
        abort_unless($offer->status === 'menunggu', 422);
        $offer->update(['status' => 'dibatalkan']);

        return back()->with('success', 'Penawaran berhasil dibatalkan.');
    }
}
