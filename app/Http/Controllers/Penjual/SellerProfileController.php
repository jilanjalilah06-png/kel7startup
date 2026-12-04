<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SellerProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $profile = $user->sellerProfile;
        abort_unless($profile instanceof SellerProfile, 404);

        return view('penjual.profile.edit', compact('profile', 'user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $profile = $user->sellerProfile;
        abort_unless($profile instanceof SellerProfile, 404);

        $data = $request->validate([
            'nama_toko' => ['required', 'string', 'max:100', 'unique:seller_profiles,nama_toko,'.$profile->id],
            'telepon' => ['required', 'string', 'max:30'],
            'alamat' => ['required', 'string', 'max:255'],
            'bank' => ['nullable', 'string', 'max:100'],
            'no_rekening' => ['nullable', 'string', 'max:50'],
            'atas_nama' => ['nullable', 'string', 'max:100'],
            'kategori_barang' => ['nullable', 'string', 'max:50'],
            'payout_method' => ['nullable', 'in:bank,e_wallet'],
            'kota' => ['required', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:10'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
        ]);

        $profile->update($data);

        return to_route('penjual.profile.edit')->with('success', 'Profil toko berhasil diperbarui.');
    }
}
