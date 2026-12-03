<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white antialiased text-neutral-900 dark:bg-neutral-950 dark:text-neutral-100">
        <div class="flex min-h-svh">
            {{-- Panel identitas --}}
            <div class="hidden lg:flex lg:w-[46%] flex-col justify-between border-r border-neutral-200 p-10 xl:p-14 dark:border-neutral-800">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3" wire:navigate>
                    <x-app-logo-icon class="size-9 text-neutral-900 dark:text-neutral-100" />
                    <span class="flex flex-col">
                        <span class="text-base font-semibold">SIGAP</span>
                        <span class="text-sm text-neutral-600 dark:text-neutral-400">BPRS Batimakmur Indah</span>
                    </span>
                </a>

                <div class="max-w-md">
                    <h2 class="text-2xl font-semibold leading-snug tracking-tight xl:text-3xl">
                        Penanganan pembiayaan bermasalah, dari laporan sampai pelunasan.
                    </h2>
                    <p class="mt-4 text-sm leading-relaxed text-neutral-600 dark:text-neutral-400">
                        Satu alur kerja untuk Legal Officer, Pimpinan Cabang, dan Direksi: pencatatan kasus, penyusunan strategi, persetujuan kesepakatan, hingga pengawasan masa uji coba.
                    </p>

                    <dl class="mt-8 space-y-3 border-t border-neutral-200 pt-6 dark:border-neutral-800">
                        <div class="flex gap-3">
                            <dt class="w-28 shrink-0 text-sm font-medium">Akses</dt>
                            <dd class="text-sm text-neutral-600 dark:text-neutral-400">Berbasis role dan cabang, dengan jejak audit.</dd>
                        </div>
                        <div class="flex gap-3">
                            <dt class="w-28 shrink-0 text-sm font-medium">Persetujuan</dt>
                            <dd class="text-sm text-neutral-600 dark:text-neutral-400">Kesepakatan diverifikasi approver sebelum berlaku.</dd>
                        </div>
                        <div class="flex gap-3">
                            <dt class="w-28 shrink-0 text-sm font-medium">Pemantauan</dt>
                            <dd class="text-sm text-neutral-600 dark:text-neutral-400">Angsuran hasil restrukturisasi dipantau per bulan.</dd>
                        </div>
                    </dl>
                </div>

                <p class="text-xs text-neutral-600 dark:text-neutral-400">
                    &copy; {{ date('Y') }} {{ config('app.name', 'SIGAP-BPRS') }} &middot; Akses terbatas untuk pengguna terotorisasi
                </p>
            </div>

            {{-- Panel formulir --}}
            <div class="flex w-full flex-col items-center justify-center px-6 py-12 sm:px-10 lg:w-[54%]">
                <a href="{{ route('home') }}" class="mb-8 flex items-center gap-2 lg:hidden" wire:navigate>
                    <x-app-logo-icon class="size-8 text-neutral-900 dark:text-neutral-100" />
                    <span class="text-base font-semibold">SIGAP</span>
                </a>

                <div class="w-full max-w-[420px]">
                    {{ $slot }}
                </div>
            </div>
        </div>
        @fluxScripts
    </body>
</html>
