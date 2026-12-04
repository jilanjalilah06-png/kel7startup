<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->with(['sellerProfile', 'wallet', 'sellerRatings'])
            ->withCount(['products', 'orders', 'sellerRatings'])
            ->whereIn('role', ['pembeli', 'penjual'])
            ->when(request('q'), function ($query, $search): void {
                $query->where(function ($searchQuery) use ($search): void {
                    $searchQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when(request('filter') === 'warning', function ($query): void {
                $warnedUserIds = AdminActivityLog::where('subject_type', 'user')
                    ->where('action', 'user_warned')
                    ->pluck('subject_id');
                $query->whereIn('id', $warnedUserIds);
            })
            ->when(request('filter') === 'blocked', fn ($query) => $query->where('status', 'blocked'))
            ->when(request('filter') === 'verified', function ($query): void {
                $query->whereHas('sellerProfile', fn ($profile) => $profile->where('is_verified', true));
            })
            ->latest()
            ->paginate(25);

        $baseUsers = User::query()->whereIn('role', ['pembeli', 'penjual']);
        $counts = [
            'all' => (clone $baseUsers)->count(),
            'warning' => AdminActivityLog::where('subject_type', 'user')
                ->where('action', 'user_warned')
                ->distinct()
                ->count('subject_id'),
            'blocked' => (clone $baseUsers)->where('status', 'blocked')->count(),
            'verified' => User::whereIn('role', ['pembeli', 'penjual'])
                ->whereHas('sellerProfile', fn ($profile) => $profile->where('is_verified', true))
                ->count(),
        ];

        $selectedId = (int) request('selected', $users->first()?->id);
        $selectedUser = $users->getCollection()->firstWhere('id', $selectedId);
        if (! $selectedUser && $users->isNotEmpty()) {
            $selectedUser = $users->first();
        }
        $selectedUser?->loadMissing(['sellerProfile', 'wallet', 'sellerRatings']);

        $reportCount = $selectedUser
            ? AdminActivityLog::where('subject_type', 'user')->where('subject_id', $selectedUser->id)->count()
            : 0;
        $adminNote = $selectedUser
            ? AdminActivityLog::where('subject_type', 'user')
                ->where('subject_id', $selectedUser->id)
                ->where('action', 'user_admin_note')
                ->latest()
                ->value('description')
            : null;

        return view('admin.users', compact('users', 'counts', 'selectedUser', 'reportCount', 'adminNote'));
    }

    /** Blokir / buka blokir user (admin tidak bisa diblokir) */
    public function toggleStatus(User $user): RedirectResponse
    {
        abort_if($user->role === 'admin', 403, 'Tidak bisa memblokir admin.');
        abort_unless(in_array($user->role, ['pembeli', 'penjual'], true), 422);

        $newStatus = $user->status === 'aktif' ? 'blocked' : 'aktif';
        $action = $newStatus === 'blocked' ? 'user_blocked' : 'user_unblocked';

        DB::transaction(function () use ($user, $newStatus, $action): void {
            $user->update(['status' => $newStatus]);
            AdminActivityLog::create([
                'admin_id' => auth()->id(),
                'action' => $action,
                'subject_type' => 'user',
                'subject_id' => $user->id,
                'description' => "Admin mengubah status {$user->role} {$user->name} menjadi {$newStatus}.",
            ]);
        });

        return back()->with('success', 'Status user diperbarui.');
    }

    public function saveNote(User $user): RedirectResponse
    {
        abort_if($user->role === 'admin', 403);
        abort_unless(in_array($user->role, ['pembeli', 'penjual'], true), 422);

        $note = trim((string) request('note'));
        if ($note === '') {
            return back()->withErrors(['note' => 'Catatan tidak boleh kosong.']);
        }

        AdminActivityLog::record(
            'user_admin_note',
            'user',
            $user->id,
            $note,
        );

        return back()->with('success', 'Catatan admin disimpan.');
    }
}
