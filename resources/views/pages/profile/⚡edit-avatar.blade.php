<?php

use Livewire\Component;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    public $avatar = '';

    public function update()
    {
        $this->validate([
            'avatar' => ['required'],
        ]);

        $user = Auth::user();

        $user->update([
            'avatar' => '/storage/avatars/' . $this->avatar . '.svg',
        ]);

        $this->dispatch('avatar-updated');

        $this->dispatch('close-modal')->to(ref: 'editAvatarModal');

        $this->dispatch('toast', variant: 'success', title: 'Success!', message: 'Avatar has been updated.');
    }
};
?>

<div>
    <x-button variant="primary" label="Change profile"
        @click="$dispatch('open-modal', { name: 'editAvatarModal' })"></x-button>


    <x-modal name="editAvatarModal" title="Change avatar" description="Choose an avatar that represents you."
        size="md">
        <x-form livewire action="update">

            <div class="space-y-5">

                {{-- Avatar Gallery Header --}}
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <h6 class="text-sm font-semibold text-heading">
                            Choose your avatar
                        </h6>

                        <span class="text-xs text-body">
                            20 available avatars
                        </span>
                    </div>

                    {{-- Avatar Grid --}}
                    <div class="grid grid-cols-4 sm:grid-cols-5 gap-3 sm:gap-4">

                        @for ($i = 1; $i <= 20; $i++)
                            <label wire:key="avatar-option-{{ $i }}"
                                class="relative flex items-center justify-center
                                   aspect-square rounded-xl cursor-pointer
                                   border-2 border-transparent
                                   bg-neutral-secondary-medium
                                   hover:border-brand/50 hover:bg-brand/5
                                   transition-all duration-200
                                   peer-checked:border-brand">

                                <input type="radio" name="avatar" wire:model.live="avatar"
                                    value="{{ $i }}" class="peer sr-only">

                                {{-- Avatar Image --}}
                                <div
                                    class="flex items-center justify-center
                                       w-full h-full rounded-xl
                                       border-2 border-transparent
                                       peer-checked:border-brand
                                       peer-checked:bg-brand/10
                                       transition-all duration-200">
                                    <img src="{{ asset("storage/avatars/{$i}.svg") }}" alt="Avatar {{ $i }}"
                                        loading="lazy"
                                        class="w-14 h-14 sm:w-16 sm:h-16
                                           object-contain
                                           transition-transform duration-200
                                           group-hover:scale-105">
                                </div>

                                {{-- Selected Indicator --}}
                                <div
                                    class="absolute -top-2 -right-2
                                       hidden peer-checked:flex
                                       items-center justify-center
                                       size-6 rounded-full
                                       bg-brand text-white
                                       shadow-sm ring-2 ring-[var(--color-card)]">
                                    <x-lucide-check class="size-3.5" />
                                </div>

                            </label>
                        @endfor

                    </div>
                </div>

                {{-- Selected Information --}}
                <div
                    class="flex items-center gap-2 p-3 rounded-lg
                       bg-neutral-secondary-medium
                       border border-default">
                    <x-lucide-info class="size-4 text-body shrink-0" />

                    <p class="text-xs text-body">
                        Select an avatar above, then click Update to save your profile picture.
                    </p>
                </div>

                {{-- Actions --}}
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-default">

                    <x-button type="button" label="Cancel" variant="secondary"
                        @click="$dispatch('close-modal', { name: 'editAvatarModal' })" />

                    <x-button type="submit" label="Update" loading-label="Updating..." variant="primary"
                        target="update" />

                </div>

            </div>

        </x-form>
    </x-modal>

</div>
