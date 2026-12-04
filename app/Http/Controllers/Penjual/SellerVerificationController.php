<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SellerVerificationController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $profile = $user->sellerProfile;
        abort_unless($profile instanceof SellerProfile, 404);

        if (in_array($profile->identity_verification_status, ['pending', 'approved'], true)) {
            return to_route('penjual.dashboard')->with('error', 'Pengajuan verifikasi sedang diproses atau sudah disetujui.');
        }

        $identityDocumentRules = $profile->identity_document_path
            && $profile->identity_verification_status !== 'rejected'
                ? ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048']
                : ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'];

        $data = $request->validate([
            'identity_document' => $identityDocumentRules,
            'face_photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'verification_consent' => ['required', 'accepted'],
        ]);

        $disk = Storage::disk('local');
        $directory = 'seller-verifications/'.$user->id;

        $identityDocumentPath = $profile->identity_document_path;
        if (isset($data['identity_document'])) {
            $identityDocumentPath = $data['identity_document']->store($directory, 'local');

            if (! is_string($identityDocumentPath)) {
                throw ValidationException::withMessages([
                    'identity_document' => 'Dokumen identitas gagal disimpan. Silakan coba lagi.',
                ]);
            }
        }

        $facePhotoPath = $data['face_photo']->store($directory, 'local');

        if (! is_string($facePhotoPath)) {
            if ($identityDocumentPath !== $profile->identity_document_path) {
                $disk->delete($identityDocumentPath);
            }

            throw ValidationException::withMessages([
                'face_photo' => 'Foto wajah gagal disimpan. Silakan coba lagi.',
            ]);
        }

        $oldPaths = array_filter([
            $identityDocumentPath !== $profile->identity_document_path ? $profile->identity_document_path : null,
            $profile->face_photo_path,
        ]);

        $profile->forceFill([
            'identity_document_path' => $identityDocumentPath,
            'face_photo_path' => $facePhotoPath,
            'identity_verification_status' => 'pending',
            'verification_note' => null,
            'verification_submitted_at' => now(),
            'verification_reviewed_at' => null,
            'is_verified' => false,
        ])->save();

        $disk->delete($oldPaths);
        AdminActivityLog::record(
            action: 'seller_verification_submitted',
            subjectType: 'seller_profile',
            subjectId: $profile->id,
            description: "{$user->name} mengirim dokumen verifikasi toko.",
        );

        return to_route('penjual.dashboard')->with('success', 'Dokumen verifikasi berhasil dikirim dan hanya dapat dilihat oleh admin.');
    }
}
