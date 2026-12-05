<?php

use Livewire\Component;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    public $email = '';
    public $username = '';

    public function mount()
    {
        $this->fillData();
    }

    public function fillData()
    {
        $this->email = Auth::user()->email;
        $this->username = Auth::user()->username;
    }

    public function update()
    {
        $this->validate([
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore(auth()->id())],
            'username' => ['required', 'min:5', Rule::unique('users', 'username')->ignore(auth()->id())],
        ]);

        $user = Auth::user();

        $user->update([
            'email' => $this->email,
            'username' => $this->username,
        ]);

        $this->reset(['email', 'username']);

        $this->fillData();

        $this->dispatch('profile-updated');

        $this->dispatch('close-modal')->to(ref: 'editProfileModal');

        $this->dispatch('toast', variant: 'success', title: 'Success!', message: 'Profile has been updated.');
    }
};
?>

<div>
    <x-button variant="primary" label="Change profile"
        @click="$dispatch('open-modal', { name: 'editProfileModal' })"></x-button>


    <x-modal name="editProfileModal" title="Edit profile" description="Manage your personal and account information."
        size="xl">
        <x-form livewire action="update">

            <div class="space-y-6">

                {{-- Personal Information --}}
                <section class="space-y-4">

                    <div class="flex items-center gap-2">
                        <div class="flex items-center justify-center size-8 rounded-lg bg-brand/10 text-brand">
                            <x-lucide-user-round class="size-4" />
                        </div>

                        <div>
                            <h6 class="text-sm font-semibold text-heading">
                                Personal information
                            </h6>

                            <p class="text-xs text-body">
                                Your registered identity information.
                            </p>
                        </div>
                    </div>

                    {{-- NIS --}}
                    <div class="space-y-1">
                        <x-text-input name="nis" label="Student identification number (NIS)"
                            value="{{ Auth::user()->nis ?? '' }}" class="cursor-not-allowed" disabled readonly>
                            <x-slot:hint>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-lucide-lock class="size-3.5" />
                                    Your NIS cannot be changed.
                                </span>
                            </x-slot:hint>
                        </x-text-input>
                    </div>

                    {{-- Name --}}
                    <div class="space-y-1">
                        <x-text-input name="name" label="Full name" value="{{ Auth::user()->name }}"
                            class="cursor-not-allowed" disabled readonly>
                            <x-slot:hint>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-lucide-lock class="size-3.5" />
                                    Your name cannot be changed.
                                </span>
                            </x-slot:hint>
                        </x-text-input>
                    </div>

                </section>

                {{-- Account Information --}}
                <section class="space-y-4">

                    <div class="flex items-center gap-2">
                        <div class="flex items-center justify-center size-8 rounded-lg bg-brand/10 text-brand">
                            <x-lucide-shield-user class="size-4" />
                        </div>

                        <div>
                            <h6 class="text-sm font-semibold text-heading">
                                Account information
                            </h6>

                            <p class="text-xs text-body">
                                Update your email address and username.
                            </p>
                        </div>
                    </div>

                    {{-- Email --}}
                    <x-text-input name="email" label="Email address" type="email" wire:model="email"
                        x-ref="autofocus" placeholder="Enter your email address" required>
                        <x-slot:hint>
                            <span class="inline-flex items-center gap-1.5">
                                <x-lucide-mail class="size-3.5" />
                                Use an active email address.
                            </span>
                        </x-slot:hint>
                    </x-text-input>

                    {{-- Username --}}
                    <x-text-input name="username" label="Username" wire:model="username"
                        placeholder="Enter your username" required>
                        <x-slot:hint>
                            <span class="inline-flex items-center gap-1.5">
                                <x-lucide-at-sign class="size-3.5" />
                                Your username is used to identify your account.
                            </span>
                        </x-slot:hint>
                    </x-text-input>

                </section>

                {{-- Information Notice --}}
                <div
                    class="flex items-start gap-3 p-3 rounded-lg
                        border border-default bg-neutral-secondary-medium">

                    <x-lucide-info class="size-4 shrink-0 text-body mt-0.5" />

                    <p class="text-xs text-body leading-relaxed">
                        Your NIS and full name are registered identity information
                        and cannot be modified through this form.
                    </p>

                </div>

                {{-- Actions --}}
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-default">

                    <x-button type="button" label="Cancel" variant="secondary"
                        @click="$dispatch('close-modal', { name: 'editProfileModal' })" />

                    <x-button type="submit" label="Save changes" loading-label="Saving..." variant="primary"
                        target="update" />

                </div>

            </div>

        </x-form>
    </x-modal>

</div>
