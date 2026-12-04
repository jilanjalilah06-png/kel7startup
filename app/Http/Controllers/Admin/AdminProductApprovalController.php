<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminProductApprovalController extends Controller
{
    public function index(): View
    {
        $products = Product::query()
            ->with('seller.sellerProfile')
            ->where('approval_status', 'pending')
            ->latest()
            ->paginate(20);

        return view('admin.product-approvals', compact('products'));
    }

    public function review(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->approval_status === 'pending', 422, 'Produk ini sudah ditinjau.');

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'approval_note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['decision'] === 'rejected' && trim((string) ($data['approval_note'] ?? '')) === '') {
            return back()->withErrors([
                'approval_note' => 'Berikan alasan agar penjual dapat memperbaiki produknya.',
            ]);
        }

        DB::transaction(function () use ($request, $product, $data): void {
            $product->update([
                'approval_status' => $data['decision'],
                'approval_note' => $data['approval_note'] ?? null,
                'reviewed_at' => now(),
            ]);
            AdminActivityLog::create([
                'admin_id' => $request->user()->id,
                'action' => 'product_'.$data['decision'],
                'subject_type' => 'product',
                'subject_id' => $product->id,
                'description' => "Admin {$data['decision']} produk {$product->nama}.",
            ]);
        });

        return back()->with('success', 'Hasil pemeriksaan produk berhasil disimpan.');
    }
}
