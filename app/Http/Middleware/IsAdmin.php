<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    /**
     * Menangani permintaan masuk.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Pastikan pengguna sudah login dan memiliki role 'admin'
        if (!auth()->check() || auth()->user()->role !== 'admin') {
            // Jika bukan admin, tending kembali ke dashboard biasa dengan pesan error
            return redirect()->route('dashboard')->with('error', 'Akses Ditolak: Halaman ini khusus Superadmin.');
        }

        return $next($request);
    }
}