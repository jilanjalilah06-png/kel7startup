<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SellerDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $wallet = Wallet::firstOrCreate(['user_id' => $user->id]);
        $sellerProfile = $user->sellerProfile;

        $products = Product::query()->where('seller_id', $user->id);
        $productStats = [
            'total' => (clone $products)->count(),
            'approved' => (clone $products)->where('approval_status', 'approved')->where('is_active', true)->count(),
            'pending' => (clone $products)->where('approval_status', 'pending')->count(),
            'rejected' => (clone $products)->where('approval_status', 'rejected')->count(),
        ];

        $ordersToShip = Order::where('status', Order::STATUS_PAID)
            ->whereHas('items', fn ($q) => $q->where('seller_id', $user->id))
            ->count();
        $conversationCount = Conversation::query()
            ->where('seller_id', $user->id)
            ->whereNull('hidden_by_seller_at')
            ->count();
        $recentProducts = Product::query()->where('seller_id', $user->id)->latest()->limit(4)->get();
        $recentConversations = Conversation::query()
            ->with(['product', 'buyer', 'latestMessage'])
            ->where('seller_id', $user->id)
            ->whereNull('hidden_by_seller_at')
            ->latest('updated_at')
            ->limit(4)
            ->get();
        $recentTransactions = WalletTransaction::query()
            ->where('wallet_id', $wallet->id)
            ->latest()
            ->limit(5)
            ->get();

        return view('penjual.dashboard', compact(
            'user',
            'wallet',
            'sellerProfile',
            'productStats',
            'ordersToShip',
            'conversationCount',
            'recentProducts',
            'recentConversations',
            'recentTransactions',
        ));
    }
}
