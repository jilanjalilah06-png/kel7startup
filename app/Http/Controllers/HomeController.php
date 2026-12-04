<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $trendingProducts = Product::query()
            ->with([
                'seller' => static function (BelongsTo $seller): void {
                    $seller->getQuery()
                        ->with('sellerProfile')
                        ->withAvg('sellerRatings', 'rating')
                        ->withCount('sellerRatings');
                },
            ])
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->latest()
            ->take(4)
            ->get();

        $productsQuery = Product::query()
            ->with([
                'seller' => static function (BelongsTo $seller): void {
                    $seller->getQuery()
                        ->with('sellerProfile')
                        ->withAvg('sellerRatings', 'rating')
                        ->withCount('sellerRatings');
                },
            ])
            ->where('is_active', true)
            ->where('approval_status', 'approved');

        if ($request->filled('q')) {
            $search = $request->string('q')->trim()->toString();
            $productsQuery->where(function (Builder $query) use ($search): void {
                $query->where('nama', 'like', '%'.$search.'%')
                    ->orWhere('kategori', 'like', '%'.$search.'%');
            });
        }

        if ($request->input('sort') === 'termurah') {
            $productsQuery->orderBy('harga');
        } else {
            $productsQuery->latest();
        }

        $products = $productsQuery->get();
        $budgetProducts = $products
            ->filter(fn (Product $product): bool => (float) $product->harga < 50000)
            ->take(4);

        return view('home', [
            'products' => $products,
            'trendingProducts' => $trendingProducts,
            'budgetProducts' => $budgetProducts,
            'searchTerm' => $request->string('q')->trim()->toString(),
        ]);
    }

    public function landing(): View
    {
        $trendingProducts = Product::query()
            ->with([
                'seller' => static function (BelongsTo $seller): void {
                    $seller->getQuery()
                        ->with('sellerProfile')
                        ->withAvg('sellerRatings', 'rating')
                        ->withCount('sellerRatings');
                },
            ])
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->latest()
            ->take(4)
            ->get();

        return view('landing', compact('trendingProducts'));
    }

    public function show(Product $product): View
    {
        // Route Model Binding: {product} otomatis dicari di DB by id
        abort_unless($product->is_active && $product->approval_status === 'approved', 404);

        $product->load([
            'seller' => static function (BelongsTo $seller): void {
                $seller->getQuery()
                    ->with('sellerProfile')
                    ->withAvg('sellerRatings', 'rating')
                    ->withCount('sellerRatings');
            },
        ]);

        return view('produk.product-detail', compact('product'));
    }
}
