<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsPremium
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->role === 'admin') {
            return $next($request);
        }

        if ($user->role === 'premium' && $user->premium_until && $user->premium_until->isPast()) {
            $user->forceFill(['role' => 'free'])->save();

            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'Masa aktif GuBah Pro Anda telah berakhir. Silakan perpanjang langganan.',
                ], 403);
            }

            return redirect()
                ->route('upgrade')
                ->with('error', 'Masa aktif GuBah Pro Anda telah berakhir. Silakan perpanjang langganan.');
        }

        if ($user->role !== 'premium') {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'Akses ditolak. Fitur ini khusus akun GuBah Pro.',
                ], 403);
            }

            return redirect()
                ->route('dashboard')
                ->with('error', 'Akses ditolak. Fitur ini khusus akun GuBah Pro.');
        }

        return $next($request);
    }
}