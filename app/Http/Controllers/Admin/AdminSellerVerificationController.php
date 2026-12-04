<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\SellerProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminSellerVerificationController extends Controller
{
    public function index(): View
    {
        $profiles = SellerProfile::query()
            ->with('user')
            ->where('identity_verification_status', 'pending')
            ->whereNotNull('identity_document_path')
            ->whereNotNull('face_photo_path')
            ->latest('verification_submitted_at')
            ->paginate(20);

        return view('admin.seller-verifications', compact('profiles'));
    }

    public function document(SellerProfile $profile, string $document): StreamedResponse
    {
        abort_unless(in_array($document, ['identity', 'face'], true), 404);

        $path = $document === 'identity' ? $profile->identity_document_path : $profile->face_photo_path;
        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download(
            $path,
            ($document === 'identity' ? 'dokumen-identitas-' : 'foto-wajah-')
                .$profile->user_id.'.'.pathinfo($path, PATHINFO_EXTENSION),
        );
    }

    public function review(Request $request, SellerProfile $profile): RedirectResponse
    {
        abort_unless($profile->identity_verification_status === 'pending', 422, 'Pengajuan ini sudah ditinjau.');
        abort_unless(
            is_string($profile->identity_document_path)
                && is_string($profile->face_photo_path)
                && Storage::disk('local')->exists($profile->identity_document_path)
                && Storage::disk('local')->exists($profile->face_photo_path),
            422,
            'Dokumen verifikasi tidak lengkap.',
        );

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'verification_note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['decision'] === 'rejected' && trim((string) ($data['verification_note'] ?? '')) === '') {
            return back()->withErrors([
                'verification_note' => 'Berikan alasan agar penjual dapat memperbaiki pengajuannya.',
            ]);
        }

        $documentPaths = [
            $profile->identity_document_path,
            $profile->face_photo_path,
        ];

        DB::transaction(function () use ($request, $profile, $data): void {
            $profile->update([
                'identity_verification_status' => $data['decision'],
                'verification_note' => $data['verification_note'] ?? null,
                'verification_reviewed_at' => now(),
                'is_verified' => $data['decision'] === 'approved',
                'identity_document_path' => null,
                'face_photo_path' => null,
            ]);
            AdminActivityLog::create([
                'admin_id' => $request->user()->id,
                'action' => 'seller_verification_'.$data['decision'],
                'subject_type' => 'seller_profile',
                'subject_id' => $profile->id,
                'description' => "Admin {$data['decision']} verifikasi toko {$profile->nama_toko}.",
            ]);
        });

        Storage::disk('local')->delete($documentPaths);

        return back()->with('success', 'Hasil verifikasi penjual berhasil disimpan.');
    }
}
