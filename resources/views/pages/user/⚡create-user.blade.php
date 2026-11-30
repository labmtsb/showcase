<?php

use App\Models\User;
use Livewire\Component;
use Illuminate\Validation\Rule;

new class extends Component {
    public $name = '';

    public $nis = '';

    public function save()
    {
        $this->validate([
            'name' => ['required'],
            'nis' => ['required', 'min:10', 'max:22'],
        ]);

        $user = null;

        try {
            $user = User::create([
                'name' => $this->name,
                'email' => $this->nis . '@lab.net',
                'username' => $this->nis,
                'nis' => $this->nis,
                'password' => Hash::make('123456'),
            ]);
        } catch (\Throwable $e) {
            // Rollback user record if already created
            $user?->delete();

            throw $e;
        }

        $this->reset(['name', 'nis']);

        $this->dispatch('users-updated');

        $this->dispatch('close-modal')->to(ref: 'addNewUserModal');

        $this->dispatch('toast', variant: 'success', title: 'Success!', message: 'Add new user successfully.');
    }
};
?>

<div>
    <x-modal name="addNewUserModal" title="Add new user">

        <ul role="list" class="space-y-2 mb-4">

            <li class="flex items-center">
                <x-lucide-circle-check class="w-5 h-5 shrink-0 text-fg-brand me-1.5" />
                <span class="text-body text-xs">The username is made from NIS</span>
            </li>

            <li class="flex items-center">
                <x-lucide-circle-check class="w-5 h-5 shrink-0 text-fg-brand me-1.5" />
                <span class="text-body text-xs">The email is made from NIS</span>
            </li>
            <li class="flex items-center">
                <x-lucide-circle-check class="w-5 h-5 shrink-0 text-fg-brand me-1.5" />
                <span class="text-body text-xs">The email domain using
                    <span class="bg-warning-soft text-fg-warning text-xs font-medium px-1.5 py-0.5 rounded">@lab.net
                    </span>
                </span>
            </li>
            <li class="flex items-center">
                <x-lucide-circle-check class="w-5 h-5 shrink-0 text-fg-brand me-1.5" />
                <span class="text-body text-xs">The default password is
                    <span class="bg-warning-soft text-fg-warning text-xs font-medium px-1.5 py-0.5 rounded">
                        123456
                    </span>
                </span>
            </li>

        </ul>

        <x-form livewire action="save">
            <x-text-input name="name" label="User original name" placeholder="Alex Pratama" wire:model="name"
                x-ref="autofocus" required />

            <x-text-input name="nis" label="User nis" placeholder="121242342353453" wire:model="nis" required />


            <div class="flex items-center justify-end gap-3">
                <x-button type="button" label="Cancel" variant="secondary"
                    @click="$dispatch('close-modal', { name: 'addNewUserModal' })" />

                <x-button type="submit" label="Add user" loading-label="Adding user..." target="save" />

            </div>
        </x-form>

    </x-modal>
</div>
