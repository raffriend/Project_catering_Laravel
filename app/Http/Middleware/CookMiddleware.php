<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CookMiddleware
{
    /**
     * Memastikan user memiliki peran Karyawan Memasak (Cook) atau Owner.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->guest(route('login'))
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        if (!Auth::user()->isCook() && !Auth::user()->isOwner()) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk bagian produksi / memasak.');
        }

        return $next($request);
    }
}
