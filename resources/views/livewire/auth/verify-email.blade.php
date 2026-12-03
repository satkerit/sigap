<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    /**
     * Send an email verification notification to the user.
     */
    public function sendVerification(): void
    {
        if (Auth::user()->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);

            return;
        }

        Auth::user()->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div class="flex flex-col gap-6">
    <x-auth-header
        title="Verifikasi email"
        description="Kami telah mengirim tautan verifikasi ke alamat email Anda. Buka tautan tersebut untuk mengaktifkan akun."
    />

    @if (session('status') == 'verification-link-sent')
        <flux:callout color="green" icon="check-circle">
            Tautan verifikasi baru telah dikirim ke email Anda.
        </flux:callout>
    @endif

    <div class="flex flex-col gap-3">
        <flux:button wire:click="sendVerification" variant="primary" class="w-full"
            wire:loading.attr="disabled" wire:target="sendVerification">
            Kirim ulang email verifikasi
        </flux:button>

        <flux:button wire:click="logout" variant="ghost" class="w-full"
            wire:loading.attr="disabled" wire:target="logout">
            Keluar
        </flux:button>
    </div>
</div>
