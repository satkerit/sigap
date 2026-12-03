<?php

use Livewire\Volt\Component;

new class extends Component {
    //
}; ?>

@php
    $user = auth()->user();
    $hasSecret = ! is_null($user->two_factor_secret);
    $isConfirmed = ! is_null($user->two_factor_confirmed_at);
    $requiresTwoFactor = $user->hasAnyRole(['Head of Legal', 'Direksi']);
@endphp

<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout heading="Keamanan" subheading="Kelola Two-Factor Authentication (2FA) untuk melindungi akun Anda">
        @if (session('status'))
            <flux:callout variant="success" icon="check-circle" class="mb-4">
                {{ session('status') }}
            </flux:callout>
        @endif

        @if ($requiresTwoFactor && ! $isConfirmed)
            <flux:callout variant="warning" icon="exclamation-triangle" class="mb-4">
                Akun Anda memiliki wewenang persetujuan. 2FA wajib diaktifkan sebelum dapat melakukan approval cut-loss.
            </flux:callout>
        @endif

        <div
            class="space-y-6"
            x-data="{
                hasSecret: @js($hasSecret),
                isConfirmed: @js($isConfirmed),
                qrCodeUrl: null,
                secretKey: null,
                recoveryCodes: [],
                async fetchQrCode() {
                    const res = await fetch('{{ url('/user/two-factor-qr-code') }}', { headers: { Accept: 'application/json' } });
                    if (res.ok) { const d = await res.json(); this.qrCodeUrl = d.svg; }
                },
                async fetchSecretKey() {
                    const res = await fetch('{{ url('/user/two-factor-secret-key') }}', { headers: { Accept: 'application/json' } });
                    if (res.ok) { const d = await res.json(); this.secretKey = d.secretKey; }
                },
                async fetchRecoveryCodes() {
                    const res = await fetch('{{ url('/user/two-factor-recovery-codes') }}', { headers: { Accept: 'application/json' } });
                    if (res.ok) { this.recoveryCodes = await res.json(); }
                },
                init() {
                    if (this.hasSecret && ! this.isConfirmed) { this.fetchQrCode(); this.fetchSecretKey(); }
                    if (this.isConfirmed) { this.fetchRecoveryCodes(); }
                }
            }"
        >
            @unless ($hasSecret)
                <div>
                    <flux:heading size="sm">Two-Factor Authentication nonaktif</flux:heading>
                    <flux:subheading>Tambahkan lapisan keamanan kedua dengan aplikasi authenticator.</flux:subheading>

                    <form method="POST" action="{{ route('two-factor.enable') }}" class="mt-4">
                        @csrf
                        <flux:button variant="primary" type="submit" icon="shield-check">Aktifkan 2FA</flux:button>
                    </form>
                </div>
            @endunless

            @if ($hasSecret && ! $isConfirmed)
                <div class="space-y-4">
                    <flux:heading size="sm">Selesaikan aktivasi 2FA</flux:heading>
                    <flux:subheading>Pindai QR code berikut dengan aplikasi authenticator, lalu masukkan kode 6 digit.</flux:subheading>

                    <div class="flex flex-wrap items-start gap-6">
                        <div class="rounded-lg bg-white p-3 ring-1 ring-neutral-200">
                            <template x-if="qrCodeUrl">
                                <div x-html="qrCodeUrl" class="size-48"></div>
                            </template>
                        </div>
                        <div class="text-sm">
                            <p class="font-medium">Kunci manual</p>
                            <p class="mt-1 break-all rounded bg-neutral-100 px-2 py-1 font-mono text-xs dark:bg-neutral-800" x-text="secretKey"></p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('two-factor.confirm') }}" class="max-w-sm space-y-4">
                        @csrf
                        <flux:input name="code" label="Kode OTP" inputmode="numeric" autocomplete="one-time-code" required />
                        @error('code')
                            <flux:text class="text-red-600">{{ $message }}</flux:text>
                        @enderror
                        <flux:button variant="primary" type="submit">Konfirmasi & Aktifkan</flux:button>
                    </form>
                </div>
            @endif

            @if ($isConfirmed)
                <div class="space-y-4">
                    <flux:callout variant="success" icon="check-circle">Two-Factor Authentication aktif.</flux:callout>

                    <div>
                        <flux:heading size="sm">Kode Pemulihan (Recovery Codes)</flux:heading>
                        <flux:subheading>Simpan kode ini di tempat aman. Setiap kode hanya dapat dipakai sekali.</flux:subheading>

                        <ul class="mt-3 grid max-w-sm grid-cols-2 gap-2 font-mono text-sm">
                            <template x-for="code in recoveryCodes" :key="code">
                                <li class="rounded bg-neutral-100 px-2 py-1 dark:bg-neutral-800" x-text="code"></li>
                            </template>
                        </ul>

                        <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}" class="mt-3">
                            @csrf
                            <flux:button type="submit" size="sm">Regenerasi Kode Pemulihan</flux:button>
                        </form>
                    </div>

                    <div class="border-t border-neutral-200 pt-4 dark:border-neutral-700">
                        <form method="POST" action="{{ route('two-factor.disable') }}">
                            @csrf
                            @method('DELETE')
                            <flux:button variant="danger" type="submit" size="sm">Nonaktifkan 2FA</flux:button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </x-settings.layout>
</section>
