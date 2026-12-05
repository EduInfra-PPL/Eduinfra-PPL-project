<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi rute operasi audit lapangan hanya untuk Auditor/Relawan dan Admin Dinas terverifikasi.
 */
class EnsureAuditorOrAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless(
            $user !== null && $user->canPerformFieldAudit(),
            403,
            'Akses ditolak. Hanya Auditor / Relawan atau Admin Dinas yang berwenang melakukan operasi audit.'
        );

        return $next($request);
    }
}
