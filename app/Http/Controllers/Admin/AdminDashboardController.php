<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\SellerRating;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Database\Query\JoinClause;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $todayOrderStatuses = ['paid', 'shipped', 'completed'];
        $stats = [
            'total_user' => User::count(),
            'total_pembeli' => User::where('role', 'pembeli')->count(),
            'total_penjual' => User::where('role', 'penjual')->count(),
            'total_produk' => Product::count(),
            'total_order' => Order::where('status', '!=', Order::STATUS_UNPAID)->count(),
            'omzet' => Order::whereIn('status', ['paid', 'shipped', 'completed'])->sum('total'),
            'gmv_today' => Order::whereIn('status', $todayOrderStatuses)
                ->whereDate('created_at', today())
                ->sum('total'),
            'transaction_today' => Order::whereIn('status', $todayOrderStatuses)
                ->whereDate('created_at', today())
                ->count(),
            'new_user_today' => User::whereDate('created_at', today())->count(),
            'active_listing' => Product::where('approval_status', 'approved')->count(),
            'low_stock_listing' => Product::where('approval_status', 'approved')->where('stok', '<=', 2)->count(),
        ];

        $pendingSellers = SellerProfile::where('identity_verification_status', 'pending')
            ->whereNotNull('identity_document_path')
            ->whereNotNull('face_photo_path')
            ->with('user')
            ->get();
        $pendingIdentityVerifications = SellerProfile::where('identity_verification_status', 'pending')
            ->whereNotNull('identity_document_path')
            ->whereNotNull('face_photo_path')
            ->count();
        $pendingProducts = Product::where('approval_status', 'pending')->count();
        $pendingWithdrawals = Withdrawal::where('status', 'pending')->with('user')->get();
        $movements = StockMovement::with('product.seller.sellerProfile')->latest()->limit(10)->get();
        $categoryTrends = Product::query()
            ->leftJoin('order_items', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('orders', function (JoinClause $join): void {
                $join->on('order_items.order_id', '=', 'orders.id')
                    ->whereIn('orders.status', [Order::STATUS_PAID, Order::STATUS_SHIPPED, Order::STATUS_COMPLETED])
                    ->where('orders.created_at', '>=', now()->subDays(30));
            })
            ->whereNotNull('products.kategori')
            ->where('products.kategori', '!=', '')
            ->selectRaw('products.kategori as kategori, COALESCE(SUM(CASE WHEN orders.id IS NOT NULL THEN order_items.qty ELSE 0 END), 0) as unit_sold, COALESCE(SUM(CASE WHEN orders.id IS NOT NULL THEN order_items.qty * order_items.harga ELSE 0 END), 0) as gross_sales')
            ->groupBy('products.kategori')
            ->orderByDesc('unit_sold')
            ->orderBy('products.kategori')
            ->get();
        $topRatedStores = SellerRating::query()
            ->select('seller_id')
            ->selectRaw('AVG(rating) as average_rating, COUNT(*) as ratings_count')
            ->with('seller.sellerProfile')
            ->groupBy('seller_id')
            ->orderByDesc('average_rating')
            ->orderByDesc('ratings_count')
            ->limit(5)
            ->get();
        $recentAdminActivities = AdminActivityLog::query()
            ->with('admin')
            ->latest()
            ->limit(5)
            ->get();
        $transactionOrders = Order::query()
            ->whereIn('status', $todayOrderStatuses)
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->get(['created_at', 'total']);
        $transactionTrend = collect();
        for ($offset = 13; $offset >= 0; $offset--) {
            $date = today()->subDays($offset);
            $orders = $transactionOrders->filter(
                fn (Order $order): bool => $order->created_at->isSameDay($date)
            );
            $transactionTrend->push([
                'label' => $date->format('d M'),
                'count' => $orders->count(),
                'amount' => (float) $orders->sum('total'),
            ]);
        }
        $categoryTotal = (float) $categoryTrends->sum('gross_sales');
        $categoryPopularity = $categoryTrends->take(5)->map(function ($trend) use ($categoryTotal): array {
            return [
                'name' => $trend->kategori,
                'unit_sold' => (int) $trend->unit_sold,
                'gross_sales' => (float) $trend->gross_sales,
                'percentage' => $categoryTotal > 0
                    ? (int) round(((float) $trend->gross_sales / $categoryTotal) * 100)
                    : 0,
            ];
        });

        return view('admin.dashboard', compact(
            'stats',
            'pendingSellers',
            'pendingIdentityVerifications',
            'pendingProducts',
            'pendingWithdrawals',
            'movements',
            'categoryTrends',
            'topRatedStores',
            'recentAdminActivities',
            'transactionTrend',
            'categoryPopularity',
        ));
    }

    /** Laporan lengkap barang masuk & keluar */
    public function stok(): View
    {
        $movements = StockMovement::with('product.seller.sellerProfile')
            ->latest()->paginate(20);

        return view('admin.stok', compact('movements'));
    }
}
