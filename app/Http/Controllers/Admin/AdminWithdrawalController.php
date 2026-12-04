<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminWithdrawalController extends Controller
{
    public function index(): View
    {
        $withdrawals = Withdrawal::with('user')->latest()->get();

        return view('admin.withdrawals', compact('withdrawals'));
    }

    public function approve(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        abort_unless($withdrawal->status === 'pending', 422);
        // Di produksi: di sini panggil API Disbursement (Xendit/Midtrans)
        DB::transaction(function () use ($request, $withdrawal): void {
            $withdrawal->update(['status' => 'success']);
            AdminActivityLog::create([
                'admin_id' => $request->user()->id,
                'action' => 'withdrawal_approved',
                'subject_type' => 'withdrawal',
                'subject_id' => $withdrawal->id,
                'description' => "Admin menandai penarikan {$withdrawal->id} senilai Rp".number_format((float) $withdrawal->nominal, 0, ',', '.').' sebagai berhasil.',
            ]);
        });

        return back()->with('success', 'Penarikan disetujui & dieksekusi.');
    }

    public function reject(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        abort_unless($withdrawal->status === 'pending', 422);

        DB::transaction(function () use ($request, $withdrawal): void {
            $withdrawal->update(['status' => 'rejected']);

            $wallet = $withdrawal->user->wallet;
            $wallet->increment('saldo_available', $withdrawal->nominal);

            WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'tipe' => 'refund',
                'nominal' => $withdrawal->nominal,
                'keterangan' => 'Penarikan ditolak, saldo dikembalikan',
            ]);
            AdminActivityLog::create([
                'admin_id' => $request->user()->id,
                'action' => 'withdrawal_rejected',
                'subject_type' => 'withdrawal',
                'subject_id' => $withdrawal->id,
                'description' => "Admin menolak penarikan {$withdrawal->id} senilai Rp".number_format((float) $withdrawal->nominal, 0, ',', '.').'; saldo dikembalikan.',
            ]);
        });

        return back()->with('success', 'Penarikan ditolak, saldo dikembalikan ke penjual.');
    }
}
