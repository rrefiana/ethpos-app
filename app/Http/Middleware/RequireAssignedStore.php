<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAssignedStore
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isStoreStaff() && $user->store_id === null) {
            abort(403, 'Akun operasional harus terhubung ke toko.');
        }

        return $next($request);
    }
}
