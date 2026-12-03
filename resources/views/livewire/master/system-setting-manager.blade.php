<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl">Pengaturan Sistem</flux:heading>
        <flux:subheading>Identitas aplikasi, parameter SLA, kebijakan keamanan, dan format dokumen.</flux:subheading>
    </div>

    @if (session('status'))
        <flux:callout color="green" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    <div class="flex flex-wrap gap-2" role="tablist" aria-label="Kelompok pengaturan">
        @foreach ($groups as $groupKey => $groupLabel)
            <flux:button
                size="sm"
                role="tab"
                :aria-selected="$activeTab === $groupKey ? 'true' : 'false'"
                variant="{{ $activeTab === $groupKey ? 'primary' : 'ghost' }}"
                wire:click="$set('activeTab', '{{ $groupKey }}')">
                {{ $groupLabel }}
            </flux:button>
        @endforeach
    </div>

    <form wire:submit="save" class="space-y-6">
        @foreach ($groups as $groupKey => $groupLabel)
            @if ($activeTab === $groupKey)
                <flux:card class="space-y-5">
                    <flux:heading size="lg">{{ $groupLabel }}</flux:heading>

                    @forelse ($settingsByGroup[$groupKey] ?? [] as $setting)
                        @php($field = str_replace('.', '_', $setting->key))
                        <flux:field>
                            <flux:label>{{ $setting->label }}</flux:label>

                            @if ($setting->type === 'text')
                                <flux:textarea wire:model="values.{{ $field }}" rows="2" />
                            @elseif ($setting->type === 'integer')
                                <flux:input type="number" min="0" wire:model="values.{{ $field }}" />
                            @elseif ($setting->type === 'email')
                                <flux:input type="email" wire:model="values.{{ $field }}" />
                            @else
                                <flux:input wire:model="values.{{ $field }}" />
                            @endif

                            @if ($setting->description)
                                <flux:description>{{ $setting->description }}</flux:description>
                            @endif

                            <flux:error name="values.{{ $field }}" />
                        </flux:field>
                    @empty
                        <flux:text class="text-sm text-neutral-600 dark:text-neutral-400">Belum ada pengaturan pada kelompok ini.</flux:text>
                    @endforelse
                </flux:card>
            @endif
        @endforeach

        <div class="flex justify-end">
            <flux:button type="submit" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="save">Simpan Pengaturan</flux:button>
        </div>
    </form>
</div>
