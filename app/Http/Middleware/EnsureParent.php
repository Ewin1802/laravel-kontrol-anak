<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hanya token milik orang tua yang aktif dan sudah punya keluarga. */
class EnsureParent
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isParent()) {
            return response()->json(['message' => 'Endpoint ini khusus akun orang tua.'], 403);
        }

        if (! $user->isActive()) {
            return response()->json(['message' => 'Akun Anda sedang dinonaktifkan. Hubungi admin.'], 403);
        }

        if ($user->family_id === null) {
            return response()->json(['message' => 'Akun belum terhubung ke keluarga.'], 409);
        }

        return $next($request);
    }
}
