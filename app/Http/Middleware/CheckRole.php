<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Cara pakai di route: ->middleware('role:penjual')
     * Bisa banyak role: ->middleware('role:admin,penjual')
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (! auth()->check()) {
            return redirect()->route('login'); // belum login
        }

        $user = auth()->user();

        if (! in_array($user->role, $roles, true)) {
            abort(403, 'Kamu tidak punya akses ke halaman ini.'); // role tidak cocok
        }

        if (in_array('admin', $roles, true)) {
            $configuredEmail = config('admin.email');
            $adminAccessAllowed = is_string($configuredEmail)
                && $configuredEmail !== ''
                    ? Str::lower($user->email) === Str::lower($configuredEmail)
                    : User::query()->where('role', 'admin')->count() === 1
                        && $user->role === 'admin';

            if (! $adminAccessAllowed) {
                abort(403, 'Akun ini tidak memiliki akses admin utama.');
            }
        }

        return $next($request); // lolos, lanjut ke controller
    }
}
