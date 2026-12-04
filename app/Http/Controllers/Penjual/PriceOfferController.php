<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\PriceOffer;
use Illuminate\Http\Request;

class PriceOfferController extends Controller
{
    public function index()
    {
        $offers = PriceOffer::with(['product', 'buyer'])
            ->where('seller_id', auth()->id())->latest()->paginate(15);

        return view('penjual.penawaran', compact('offers'));
    }

    public function respond(Request $request, PriceOffer $offer)
    {
        abort_unless($offer->seller_id === auth()->id(), 403);
        abort_unless($offer->status === 'menunggu', 422, 'Penawaran ini sudah dijawab.');
        abort_if($offer->berlaku_sampai && $offer->berlaku_sampai->isPast(), 422, 'Penawaran sudah kedaluwarsa.');

        $data = $request->validate(['keputusan' => ['required', 'in:diterima,ditolak']]);
        $offer->update(['status' => $data['keputusan'], 'dijawab_pada' => now()]);

        return back()->with('success', $data['keputusan'] === 'diterima'
            ? 'Penawaran diterima. Hubungi pembeli atau lanjutkan transaksi sesuai kesepakatan.'
            : 'Penawaran ditolak.');
    }
}
