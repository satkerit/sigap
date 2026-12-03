<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public string $password = '';

    /**
     * Confirm the current user's password.
     */
    public function confirmPassword(): void
    {
        $this->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->validate([
            'email' => Auth::user()->email,
            'password' => $this->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        session(['auth.password_confirmed_at' => time()]);

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="flex flex-col gap-6">
    <x-auth-header
        title="Konfirmasi kata sandi"
        description="Area ini memerlukan verifikasi ulang. Masukkan kata sandi Anda untuk melanjutkan."
    />

    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="confirmPassword" class="flex flex-col gap-6">
        <flux:input
            wire:model="password"
            id="password"
            label="Kata sandi"
            type="password"
            name="password"
            required
            autocomplete="current-password"
            placeholder="Kata sandi"
        />

        <flux:button variant="primary" type="submit" class="w-full" wire:loading.attr="disabled" wire:target="confirmPassword">Konfirmasi</flux:button>
    </form>
</div>
