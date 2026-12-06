<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class DeliveryMiddleware
{
    /**
     * Memastikan user memiliki peran Karyawan Pengiriman (Delivery) atau Owner.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->guest(route('login'))
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        if (!Auth::user()->isDelivery() && !Auth::user()->isOwner()) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk bagian pengiriman.');
        }

        return $next($request);
    }
}
