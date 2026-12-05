<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Fungsi 'handle' ini bertindak sebagai satpam yang memeriksa setiap permintaan (request) masuk.
     * Parameter '...$roles' menampung daftar role apa saja yang diizinkan masuk ke halaman tersebut.
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        // 1. Cek apakah user sudah login. Jika belum, lempar ke halaman login.
        if (!auth()->check()) {
            return redirect('/login');
        }

        // 2. Ambil data user yang sedang login saat ini.
        $user = auth()->user();

        // 3. Cek apakah role user tersebut termasuk dalam daftar role yang diizinkan ($roles).
        if (in_array($user->role, $roles)) {
            // Jika cocok, persilakan user lanjut masuk ke halaman yang dituju.
            return $next($request);
        }

        // 4. Jika role tidak cocok, tolak akses dan tampilkan pesan error 403 (Terlarang).
        abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk membuka halaman ini.');
    }
}