<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        Password::sendResetLink($this->only('email'));

        session()->flash('status', 'Tautan reset akan dikirim bila akun terdaftar.');
    }
}; ?>

<div class="flex flex-col gap-6">
    <x-auth-header title="Lupa kata sandi" description="Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru." />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="sendPasswordResetLink" class="flex flex-col gap-6">
        <flux:input wire:model="email" label="Email" type="email" name="email" required autofocus placeholder="nama@bprs.co.id" />

        <flux:button variant="primary" type="submit" class="w-full" wire:loading.attr="disabled" wire:target="sendPasswordResetLink">Kirim tautan reset</flux:button>
    </form>

    <p class="text-center text-sm text-neutral-600 dark:text-neutral-400">
        Ingat kata sandi Anda?
        <x-text-link href="{{ route('login') }}">Kembali masuk</x-text-link>
    </p>
</div>
