<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class StrictOwnerMiddleware
{
    /**
     * Khusus untuk hak akses Pemilik (Owner) secara ketat.
     * Role admin, cashier, cook, delivery, instansi_admin, dan customer ditolak (403).
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->guest(route('login'))
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        if (!Auth::user()->isStrictOwner()) {
            abort(403, 'Akses ditolak. Fitur pengelolaan akun staf hanya dapat diakses oleh Pemilik (Owner).');
        }

        return $next($request);
    }
}
