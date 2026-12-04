<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $orderCounts = collect();
        $wallet = null;

        if ($user instanceof User && $user->role === 'pembeli') {
            $orderCounts = Order::query()
                ->where('buyer_id', $user->id)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');
        }

        if ($user instanceof User && $user->role === 'penjual') {
            $wallet = Wallet::query()->where('user_id', $user->id)->first();
        }

        $sellerProfile = $user instanceof User ? $user->sellerProfile : null;

        return view('profile.show', compact('user', 'orderCounts', 'wallet', 'sellerProfile'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'current_password' => ['required_with:password', 'nullable', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $user->name = $validated['name'];

        if (filled($validated['password'] ?? null)) {
            $user->password = $validated['password'];
        }

        $user->save();

        return to_route('profile')->with('success', 'Pengaturan akun berhasil diperbarui.');
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $data = $request->validate([
            'profile_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $photoPath = $data['profile_photo']->store('profile-photos/'.$user->id, 'public');

        if (! is_string($photoPath)) {
            throw ValidationException::withMessages([
                'profile_photo' => 'Foto profil gagal disimpan. Silakan coba lagi.',
            ]);
        }

        $previousPhotoPath = $user->profile_photo_path;
        $user->forceFill(['profile_photo_path' => $photoPath])->save();

        if (filled($previousPhotoPath)) {
            Storage::disk('public')->delete($previousPhotoPath);
        }

        return to_route('profile')->with('success', 'Foto profil berhasil diperbarui.');
    }
}
