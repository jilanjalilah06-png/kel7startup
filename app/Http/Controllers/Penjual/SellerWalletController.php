<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SellerWalletController extends Controller
{
    public function index()
    {
        $wallet = Wallet::firstOrCreate(['user_id' => auth()->id()]);
        $transactions = WalletTransaction::where('wallet_id', $wallet->id)->latest()->get();
        $withdrawals = Withdrawal::where('user_id', auth()->id())->latest()->get();

        return view('penjual.dompet', compact('wallet', 'transactions', 'withdrawals'));
    }

    public function withdraw(Request $request)
    {
        $data = $request->validate([
            'nominal' => 'required|numeric|min:10000',
            'bank' => 'required|string|max:50',
            'no_rekening' => 'required|string|max:50',
            'atas_nama' => 'required|string|max:100',
        ]);

        $wallet = auth()->user()->wallet;

        if (! $wallet || $wallet->saldo_available < $data['nominal']) {
            return back()->with('error', 'Saldo tersedia tidak cukup.');
        }

        DB::transaction(function () use ($wallet, $data) {
            $wallet->decrement('saldo_available', $data['nominal']);

            Withdrawal::create([...$data, 'user_id' => auth()->id(), 'status' => 'pending']);

            WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'tipe' => 'withdraw',
                'nominal' => $data['nominal'],
                'keterangan' => 'Permintaan tarik dana ke '.$data['bank'],
            ]);
        });

        return back()->with('success', 'Permintaan penarikan dikirim, menunggu persetujuan admin.');
    }
}
