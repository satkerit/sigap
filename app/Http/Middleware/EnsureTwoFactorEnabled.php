<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mewajibkan 2FA aktif bagi akun dengan wewenang persetujuan (mis. approve cut-loss).
 */
class EnsureTwoFactorEnabled
{
    /**
     * Role yang wajib mengaktifkan Two-Factor Authentication.
     *
     * @var list<string>
     */
    private const APPROVER_ROLES = ['Head of Legal', 'Direksi'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null
            && $user->hasAnyRole(self::APPROVER_ROLES)
            && ! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect()
                ->route('settings.security')
                ->with('status', 'Aktifkan Two-Factor Authentication terlebih dahulu untuk mengakses fitur persetujuan.');
        }

        return $next($request);
    }
}
