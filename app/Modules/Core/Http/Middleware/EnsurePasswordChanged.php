<?php

namespace App\Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password) {
            if (! $request->routeIs('password.change', 'password.change.update', 'logout')) {
                return redirect()
                    ->route('password.change')
                    ->with('warning', 'Anda menggunakan password sementara. Wajib ganti password sebelum menggunakan sistem.');
            }
        }

        return $next($request);
    }
}
