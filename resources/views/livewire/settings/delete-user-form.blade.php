<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component {
    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<section class="mt-10 space-y-6">
    <div class="mb-5">
        <flux:heading>Hapus akun</flux:heading>
        <flux:subheading>Menghapus akun juga menghapus seluruh data yang melekat padanya.</flux:subheading>
    </div>

    <flux:modal.trigger name="confirm-user-deletion">
        <flux:button variant="danger" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
            Hapus akun
        </flux:button>
    </flux:modal.trigger>

    <flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
        <form wire:submit="deleteUser" class="space-y-6">
            <div>
                <flux:heading size="lg">Yakin ingin menghapus akun Anda?</flux:heading>

                <flux:subheading>
                    Setelah dihapus, akun dan seluruh datanya tidak dapat dipulihkan. Masukkan kata sandi Anda untuk mengonfirmasi.
                </flux:subheading>
            </div>

            <flux:input wire:model="password" id="password" label="Kata sandi" type="password" name="password" />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Batal</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" type="submit" wire:loading.attr="disabled" wire:target="deleteUser">Hapus akun</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
