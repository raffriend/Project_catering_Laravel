<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EmployeeMiddleware
{
    /**
     * Memastikan user memiliki peran Karyawan (Employee) atau Pemilik (Owner).
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->guest(route('login'))
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        if (!Auth::user()->isEmployee() && !Auth::user()->isOwner()) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk Karyawan dan Pemilik.');
        }

        return $next($request);
    }
}
