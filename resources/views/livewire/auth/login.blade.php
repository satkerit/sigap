<?php

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    #[Validate('required|string|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->ensureIsNotRateLimited();

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
    }
}; ?>

<div class="flex flex-col gap-6">
    <x-auth-header title="Masuk ke akun Anda" description="Masukkan email dan kata sandi untuk mengakses dashboard SIGAP." />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="login" class="flex flex-col gap-6">
        <flux:input wire:model="email" label="Email" type="email" name="email" required autofocus autocomplete="email" placeholder="nama@bprs.co.id" />

        <div class="relative">
            <flux:input
                wire:model="password"
                label="Kata sandi"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="Kata sandi"
            />

            @if (Route::has('password.request'))
                <x-text-link class="absolute right-0 top-0" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </x-text-link>
            @endif
        </div>

        <flux:checkbox wire:model="remember" label="Ingat saya" />

        <flux:button variant="primary" type="submit" class="w-full" wire:loading.attr="disabled" wire:target="login">Masuk</flux:button>
    </form>

    <p class="text-center text-xs text-neutral-600 dark:text-neutral-400">
        Akun dibuat oleh administrator sistem. Hubungi admin bila Anda belum memiliki akses.
    </p>

    @if (! app()->isProduction())
        <div class="rounded-lg border border-dashed border-neutral-300 p-4 dark:border-neutral-700">
            <flux:heading size="sm">Shortcut development</flux:heading>
            <flux:text class="mt-1 text-xs">
                Login cepat dengan akun seed. Hanya tersedia di development dan tidak aktif di production.
            </flux:text>

            <div class="mt-3 grid grid-cols-2 gap-2">
                @foreach ([
                    'superadmin@sigap.test' => 'Super Admin',
                    'headlegal@sigap.test' => 'Head of Legal',
                    'legal.jkt@sigap.test' => 'Legal Officer',
                    'pincab.jkt@sigap.test' => 'Pincab',
                    'direksi@sigap.test' => 'Direksi',
                ] as $email => $label)
                    <flux:button size="sm" variant="filled" href="{{ route('dev.login', ['as' => $email]) }}" class="justify-start">
                        {{ $label }}
                    </flux:button>
                @endforeach
            </div>
        </div>
    @endif
</div>
