<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::where('seller_id', auth()->id())->latest()->get();

        return view('penjual.products.index', compact('products'));
    }

    public function create()
    {
        $profile = auth()->user()->sellerProfile;
        if (! $profile?->isReadyToSell()) {
            return to_route('penjual.dashboard')->with('error', 'Lengkapi profil toko sebelum menambahkan produk.');
        }

        return view('penjual.products.create');
    }

    public function store(Request $request)
    {
        $profile = auth()->user()->sellerProfile;
        if (! $profile?->isReadyToSell()) {
            return to_route('penjual.dashboard')->with('error', 'Lengkapi profil toko sebelum menambahkan produk.');
        }

        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'deskripsi' => 'nullable|string',
            'harga' => 'required|numeric|min:1000',
            'stok' => 'required|integer|min:0',
            'berat' => 'required|integer|min:100',      // gram
            'kategori' => 'nullable|string|max:50',
            'foto' => 'nullable|image|max:2048',        // maks 2MB
        ]);

        if ($request->hasFile('foto')) {
            // simpan ke storage/app/public/produk/, return path-nya
            $data['foto'] = $request->file('foto')->store('produk', 'public');
        }

        $data['seller_id'] = auth()->id();
        $data['approval_status'] = 'pending';
        $data['approval_note'] = null;
        $data['reviewed_at'] = null;

        $product = Product::create($data);

        if ($product->stok > 0) {
            StockMovement::create([
                'product_id' => $product->id, 'tipe' => 'masuk',
                'qty' => $product->stok, 'referensi' => 'stok-awal',
                'catatan' => 'Stok awal saat produk dibuat',
            ]);
        }
        AdminActivityLog::record(
            action: 'product_submitted',
            subjectType: 'product',
            subjectId: $product->id,
            description: auth()->user()->name." mengajukan produk {$product->nama} untuk persetujuan admin.",
        );

        return redirect()->route('penjual.products.index')
            ->with('success', 'Produk berhasil ditambahkan!');
    }

    public function edit(Product $product)
    {
        abort_unless($product->seller_id === auth()->id(), 403);

        return view('penjual.products.edit', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        abort_unless($product->seller_id === auth()->id(), 403);

        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'deskripsi' => 'nullable|string',
            'harga' => 'required|numeric|min:1000',
            'berat' => 'required|integer|min:100',
            'kategori' => 'nullable|string|max:50',
            'foto' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('produk', 'public');
        }

        $data['approval_status'] = 'pending';
        $data['approval_note'] = null;
        $data['reviewed_at'] = null;

        $product->update($data);
        AdminActivityLog::record(
            action: 'product_resubmitted',
            subjectType: 'product',
            subjectId: $product->id,
            description: auth()->user()->name." memperbarui dan mengajukan ulang produk {$product->nama}.",
        );

        return redirect()->route('penjual.products.index')->with('success', 'Produk diperbarui dan dikirim kembali untuk persetujuan admin.');
    }

    /** "Hapus" = arsip (nonaktifkan), histori order tetap aman */
    public function destroy(Product $product)
    {
        abort_unless($product->seller_id === auth()->id(), 403);
        $product->update(['is_active' => false]);

        return back()->with('success', 'Produk dinonaktifkan.');
    }

    /** Tambah stok → otomatis tercatat sebagai BARANG MASUK */
    public function addStock(Request $request, Product $product)
    {
        abort_unless($product->seller_id === auth()->id(), 403);

        $data = $request->validate(['qty' => 'required|integer|min:1']);

        $product->increment('stok', $data['qty']);
        StockMovement::create([
            'product_id' => $product->id, 'tipe' => 'masuk',
            'qty' => $data['qty'], 'referensi' => 'restock',
            'catatan' => 'Penambahan stok oleh penjual',
        ]);
        AdminActivityLog::record(
            action: 'product_stock_added',
            subjectType: 'product',
            subjectId: $product->id,
            description: auth()->user()->name." menambah stok {$product->nama} sebanyak {$data['qty']} unit.",
        );

        return back()->with('success', 'Stok ditambahkan.');
    }
}
