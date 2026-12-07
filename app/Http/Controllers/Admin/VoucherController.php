<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(): View
    {
        return view('admin.vouchers', [
            'vouchers' => Voucher::query()->latest()->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Voucher::create($this->validatedVoucher($request));

        return back()->with('success', 'Voucher berhasil dibuat.');
    }

    public function update(Request $request, Voucher $voucher): RedirectResponse
    {
        $voucher->update($this->validatedVoucher($request, $voucher));

        return back()->with('success', 'Voucher berhasil diperbarui.');
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        $voucher->delete();

        return back()->with('success', 'Voucher berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedVoucher(Request $request, ?Voucher $voucher = null): array
    {
        $request->merge([
            'code' => mb_strtoupper(trim((string) $request->input('code'))),
        ]);

        $discountValueRules = ['required', 'numeric', 'min:1'];
        if ($request->input('discount_type') === 'percentage') {
            $discountValueRules[] = 'max:100';
        }

        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('vouchers', 'code')->ignore($voucher?->id),
            ],
            'discount_type' => ['required', Rule::in(['fixed', 'percentage'])],
            'discount_value' => $discountValueRules,
            'min_subtotal' => ['required', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:1'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
