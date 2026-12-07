<?php

namespace App\Http\Controllers\Pembeli;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\UserAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserAddressController extends Controller
{
    public function store(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validatedAddress($request);
        $user = $request->user();
        $isDefault = $request->boolean('is_default') || ! $user->addresses()->exists();
        $data['is_default'] = $isDefault;

        $address = DB::transaction(function () use ($data, $user, $isDefault): UserAddress {
            if ($isDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            return $user->addresses()->create($data);
        });

        return $this->checkoutRedirect($product, $address->id)->with('success', 'Alamat baru berhasil disimpan.');
    }

    public function update(Request $request, Product $product, UserAddress $address): RedirectResponse
    {
        $address = $request->user()->addresses()->findOrFail($address->id);
        $data = $this->validatedAddress($request);
        $isDefault = $request->boolean('is_default', $address->is_default);
        $data['is_default'] = $isDefault;

        DB::transaction(function () use ($address, $data, $request, $isDefault): void {
            if ($isDefault) {
                $request->user()->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            }

            $address->update($data);
        });

        return $this->checkoutRedirect($product, $address->id)->with('success', 'Alamat berhasil diperbarui.');
    }

    public function destroy(Request $request, Product $product, UserAddress $address): RedirectResponse
    {
        $user = $request->user();
        $address = $user->addresses()->findOrFail($address->id);
        $wasDefault = $address->is_default;

        DB::transaction(function () use ($address, $user, $wasDefault): void {
            $address->delete();

            if ($wasDefault) {
                $nextAddress = $user->addresses()->latest('id')->first();
                $nextAddress?->update(['is_default' => true]);
            }
        });

        return $this->checkoutRedirect($product)->with('success', 'Alamat berhasil dihapus.');
    }

    public function setDefault(Request $request, Product $product, UserAddress $address): RedirectResponse
    {
        $user = $request->user();
        $address = $user->addresses()->findOrFail($address->id);

        DB::transaction(function () use ($address, $user): void {
            $user->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return $this->checkoutRedirect($product, $address->id)->with('success', 'Alamat utama berhasil diubah.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedAddress(Request $request): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:40'],
            'nama_penerima' => ['required', 'string', 'max:120'],
            'telepon_penerima' => ['required', 'string', 'max:30'],
            'alamat' => ['required', 'string', 'min:10', 'max:2000'],
            'kota' => ['required', 'string', 'max:100'],
            'provinsi' => ['required', 'string', 'max:100'],
            'kode_pos' => ['required', 'string', 'max:10'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_default' => ['nullable', 'boolean'],
        ]);
    }

    private function checkoutRedirect(Product $product, ?int $addressId = null): RedirectResponse
    {
        return redirect()->route('pembeli.checkout', array_filter([
            'product' => $product,
            'address_id' => $addressId,
        ]));
    }
}
