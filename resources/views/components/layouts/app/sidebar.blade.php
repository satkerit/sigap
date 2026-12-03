<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-neutral-900">
        <flux:sidebar sticky stashable class="border-r border-neutral-200 bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900">
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

            <a href="{{ route('dashboard') }}" class="mr-5" wire:navigate>
                <x-app-logo />
            </a>

            <flux:navlist variant="outline">
                <flux:navlist.group heading="Operasional" class="grid">
                    <flux:navlist.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>Dashboard</flux:navlist.item>

                    @can('viewAny', App\Models\FinancingCase::class)
                        <flux:navlist.item icon="briefcase" :href="route('cases.index')" :current="request()->routeIs('cases.*')" wire:navigate>Kasus Pembiayaan</flux:navlist.item>
                    @endcan

                    @if (auth()->user()->hasAnyRole(\App\Models\User::OVERSEER_ROLES))
                        <flux:navlist.item icon="clipboard-document-check" :href="route('approvals.index')" :current="request()->routeIs('approvals.*')" wire:navigate>Persetujuan Cut-Loss</flux:navlist.item>
                    @endif

                    @can('probation.manage')
                        <flux:navlist.item icon="calendar-days" :href="route('probation.index')" :current="request()->routeIs('probation.*')" wire:navigate>Pemantauan Probation</flux:navlist.item>
                    @endcan

                    @can('reports.export')
                        <flux:navlist.item icon="chart-bar-square" :href="route('reports.index')" :current="request()->routeIs('reports.*')" wire:navigate>Laporan & Ekspor</flux:navlist.item>
                    @endcan
                </flux:navlist.group>

                @role('Super Admin')
                    <flux:navlist.group heading="Master Data" class="grid">
                        <flux:navlist.item icon="building-office-2" :href="route('master.branches')" :current="request()->routeIs('master.branches')" wire:navigate>Kantor Cabang</flux:navlist.item>
                        <flux:navlist.item icon="users" :href="route('master.users')" :current="request()->routeIs('master.users')" wire:navigate>Pengguna</flux:navlist.item>
                        <flux:navlist.item icon="shield-check" :href="route('master.roles')" :current="request()->routeIs('master.roles')" wire:navigate>Role &amp; Permission</flux:navlist.item>
                        <flux:navlist.item icon="cog-6-tooth" :href="route('master.settings')" :current="request()->routeIs('master.settings')" wire:navigate>Pengaturan Sistem</flux:navlist.item>
                    </flux:navlist.group>
                @endrole
            </flux:navlist>

            <flux:spacer />

            <!-- Desktop User Menu -->
            <flux:dropdown position="bottom" align="start">
                <flux:profile
                    :name="auth()->user()->name"
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevrons-up-down"
                />

                <flux:menu class="w-[220px]">
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span
                                        class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                    >
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>

                                <div class="grid flex-1 text-left text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item href="{{ route('settings.profile') }}" icon="cog" wire:navigate>Pengaturan</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            Keluar
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <a href="{{ route('dashboard') }}" class="ml-1" wire:navigate>
                <x-app-logo />
            </a>

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span
                                        class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                    >
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>

                                <div class="grid flex-1 text-left text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item href="{{ route('settings.profile') }}" icon="cog" wire:navigate>Pengaturan</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            Keluar
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @fluxScripts
    </body>
</html>
