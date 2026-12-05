<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        $hiddenColumn = $user->role === 'pembeli' ? 'hidden_by_buyer_at' : 'hidden_by_seller_at';
        $showHidden = $request->boolean('hidden');
        $searchTerm = $request->string('q')->trim()->toString();

        $conversations = Conversation::query()
            ->with(['product', 'buyer.sellerProfile', 'seller.sellerProfile', 'latestMessage.sender'])
            ->where(function (Builder $query) use ($user): void {
                $query->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->when($showHidden, fn (Builder $query) => $query->whereNotNull($hiddenColumn))
            ->when(! $showHidden, fn (Builder $query) => $query->whereNull($hiddenColumn))
            ->when($searchTerm !== '', function (Builder $query) use ($searchTerm): void {
                $query->whereHas('messages', static function (Builder $messages) use ($searchTerm): void {
                    $messages->where('body', 'like', '%'.$searchTerm.'%');
                });
            })
            ->orderByDesc('updated_at')
            ->get();

        return view('chats.index', compact('conversations', 'user', 'showHidden', 'searchTerm'));
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);
        abort_unless($conversation->buyer_id === $user->id || $conversation->seller_id === $user->id, 404);

        $conversation->load(['product', 'buyer.sellerProfile', 'seller.sellerProfile', 'messages.sender']);
        $isBlocked = $conversation->isBlocked();
        $isBlockedByMe = $conversation->isBlockedBy($user);
        $isHiddenForMe = $conversation->isHiddenFor($user);

        return view('chats.show', compact('conversation', 'user', 'isBlocked', 'isBlockedByMe', 'isHiddenForMe'));
    }

    public function start(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->role === 'pembeli', 403);
        abort_unless($product->is_active && $product->approval_status === 'approved', 404);
        abort_unless($product->seller_id !== $user->id, 403, 'Kamu tidak dapat mengirim pesan ke dirimu sendiri.');

        $conversation = Conversation::query()->firstOrCreate([
            'product_id' => $product->id,
            'buyer_id' => $user->id,
            'seller_id' => $product->seller_id,
        ]);

        if ($conversation->hidden_by_buyer_at !== null) {
            $conversation->forceFill(['hidden_by_buyer_at' => null])->save();
        }

        return to_route('chats.show', $conversation);
    }

    public function store(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);
        abort_unless($conversation->buyer_id === $user->id || $conversation->seller_id === $user->id, 404);

        if ($conversation->isBlocked()) {
            return to_route('chats.show', $conversation)->with('error', 'Pesan tidak dapat dikirim karena chat ini sedang diblokir.');
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $conversation->messages()->create([
            'sender_id' => $user->id,
            'body' => $data['body'],
        ]);
        $conversation->touch();

        return to_route('chats.show', $conversation);
    }

    public function hide(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);
        abort_unless($conversation->buyer_id === $user->id || $conversation->seller_id === $user->id, 404);

        $column = $user->id === $conversation->buyer_id ? 'hidden_by_buyer_at' : 'hidden_by_seller_at';
        $conversation->forceFill([$column => now()])->save();

        return to_route('chats.index')->with('success', 'Chat disembunyikan dari riwayat utama.');
    }

    public function unhide(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);
        abort_unless($conversation->buyer_id === $user->id || $conversation->seller_id === $user->id, 404);

        $column = $user->id === $conversation->buyer_id ? 'hidden_by_buyer_at' : 'hidden_by_seller_at';
        $conversation->forceFill([$column => null])->save();

        return to_route('chats.index')->with('success', 'Chat dikembalikan ke riwayat utama.');
    }

    public function block(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);
        abort_unless($conversation->buyer_id === $user->id || $conversation->seller_id === $user->id, 404);

        $column = $user->id === $conversation->buyer_id ? 'blocked_by_buyer_at' : 'blocked_by_seller_at';
        $conversation->forceFill([$column => now()])->save();

        return to_route('chats.show', $conversation)->with('success', 'Chat diblokir. Tidak ada pesan baru yang dapat dikirim.');
    }

    public function unblock(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);
        abort_unless($conversation->buyer_id === $user->id || $conversation->seller_id === $user->id, 404);

        $column = $user->id === $conversation->buyer_id ? 'blocked_by_buyer_at' : 'blocked_by_seller_at';
        $conversation->forceFill([$column => null])->save();

        return to_route('chats.show', $conversation)->with('success', 'Pemblokiran chat kamu dibatalkan.');
    }
}
