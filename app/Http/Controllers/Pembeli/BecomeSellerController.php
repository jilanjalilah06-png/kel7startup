<?php

namespace App\Http\Controllers\Pembeli;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\SellerProfile;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class BecomeSellerController extends Controller
{
    public function create(Request $request): View
    {
        abort_unless($request->user()?->role === 'pembeli', 403, 'Hanya pembeli yang dapat mengajukan toko.');

        return view('pembeli.jadi_pembeli');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        abort_unless($user->role === 'pembeli', 403, 'Hanya pembeli yang dapat mengajukan toko.');
        abort_if($user->sellerProfile()->exists(), 409, 'Akun ini sudah memiliki toko.');

        $data = $request->validate([
            'bank' => ['required', 'string', 'max:100'],
            'no_rekening' => ['required', 'string', 'max:50'],
            'atas_nama' => ['required', 'string', 'max:100'],
            'identity_document' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'verification_consent' => ['required', 'accepted'],
        ]);

        $identityDocumentPath = $data['identity_document']->store('seller-verifications/'.$user->id, 'local');

        if (! is_string($identityDocumentPath)) {
            throw ValidationException::withMessages([
                'identity_document' => 'Foto KTP gagal disimpan. Silakan coba lagi.',
            ]);
        }

        unset($data['identity_document'], $data['verification_consent']);

        try {
            DB::transaction(function () use ($user, $data, $identityDocumentPath): void {
                $user->update(['role' => 'penjual']);
                $profile = SellerProfile::create([
                    'user_id' => $user->id,
                    'nama_toko' => 'Toko '.$user->id,
                    'payout_method' => 'bank',
                    'kategori_barang' => 'Lainnya',
                    'identity_document_path' => $identityDocumentPath,
                    'bank' => $data['bank'],
                    'no_rekening' => $data['no_rekening'],
                    'atas_nama' => $data['atas_nama'],
                ]);
                Wallet::firstOrCreate(['user_id' => $user->id]);
                AdminActivityLog::record(
                    action: 'seller_application_submitted',
                    subjectType: 'seller_profile',
                    subjectId: $profile->id,
                    description: "{$user->name} mengajukan akun penjual dan menunggu persetujuan.",
                );
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($identityDocumentPath);

            throw $exception;
        }

        $message = $user->hasVerifiedEmail()
            ? 'Pengajuan toko berhasil dikirim. KTP tersimpan secara privat; lanjutkan verifikasi identitas dari dashboard toko.'
            : 'Pengajuan toko berhasil dikirim. Verifikasi email dari profil sebelum membuka dashboard toko.';

        return to_route('profile')->with('success', $message);
    }
}
