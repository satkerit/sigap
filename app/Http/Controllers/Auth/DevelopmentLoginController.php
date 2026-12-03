<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class DevelopmentLoginController
{
    /**
     * Login cepat memakai akun seed untuk mempercepat pengembangan.
     * Route ini hanya didaftarkan di luar production (lihat routes/auth.php).
     */
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        $email = (string) $request->query('as');

        $user = User::where('email', $email)->first();

        if ($user === null) {
            throw new NotFoundHttpException('Akun development tidak ditemukan.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
