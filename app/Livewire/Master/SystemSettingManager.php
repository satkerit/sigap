<?php

namespace App\Livewire\Master;

use App\Models\SystemSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Panel pengaturan sistem umum (khusus Super Admin).
 */
#[Layout('components.layouts.app')]
class SystemSettingManager extends Component
{
    /**
     * Otorisasi dijalankan pada setiap request Livewire, bukan hanya saat halaman dimuat.
     */
    public function boot(): void
    {
        Gate::authorize('manage-master');
    }

    public string $activeTab = SystemSetting::GROUP_IDENTITY;

    /**
     * Nilai pengaturan, diindeks memakai nama field aman (titik diganti garis bawah).
     *
     * @var array<string, string|null>
     */
    public array $values = [];

    public function mount(): void
    {
        foreach (SystemSetting::allKeyed() as $key => $setting) {
            $this->values[$this->fieldName($key)] = $setting->value;
        }
    }

    public function save(): void
    {
        $rules = [];

        foreach (SystemSetting::allKeyed() as $key => $setting) {
            $rules['values.'.$this->fieldName($key)] = match ($setting->type) {
                'integer' => ['nullable', 'integer', 'min:0'],
                'email' => ['nullable', 'email', 'max:255'],
                'url' => ['nullable', 'url', 'max:255'],
                default => ['nullable', 'string', 'max:1000'],
            };
        }

        $this->validate($rules);

        foreach (SystemSetting::allKeyed() as $key => $setting) {
            $setting->update([
                'value' => $this->values[$this->fieldName($key)] ?? null,
            ]);
        }

        session()->flash('status', 'Pengaturan sistem disimpan.');
    }

    public function render(): View
    {
        return view('livewire.master.system-setting-manager', [
            'settingsByGroup' => SystemSetting::query()->orderBy('id')->get()->groupBy('group'),
            'groups' => SystemSetting::GROUPS,
        ]);
    }

    private function fieldName(string $key): string
    {
        return str_replace('.', '_', $key);
    }
}
