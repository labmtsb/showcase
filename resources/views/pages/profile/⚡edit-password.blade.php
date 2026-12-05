<?php

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    public $current_password = '';
    public $password = '';
    public $password_confirmation = '';

    public function update()
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'min:5', 'confirmed'],
        ]);

        $user = Auth::user();

        $user->update([
            'password' => Hash::make($this->password),
        ]);

        $this->reset(['current_password', 'password', 'password_confirmation']);

        $this->dispatch('close-modal')->to(ref: 'editPasswordModal');

        $this->dispatch('toast', variant: 'success', title: 'Success!', message: 'Password has been updated.');
    }
};
?>

<div>
    <x-button variant="danger" label="Change password"
        @click="$dispatch('open-modal', { name: 'editPasswordModal' })"></x-button>


    <x-modal name="editPasswordModal" title="Change password"
        description="Verify your current password before setting a new one." size="md">
        <x-form livewire action="update">

            <div class="space-y-6">

                {{-- Current Password --}}
                <section class="space-y-4">

                    <div class="flex items-center gap-2">
                        <div class="flex items-center justify-center size-8 rounded-lg bg-brand/10 text-brand">
                            <x-lucide-lock-keyhole class="size-4" />
                        </div>

                        <div>
                            <h6 class="text-sm font-semibold text-heading">
                                Current password
                            </h6>

                            <p class="text-xs text-body">
                                Verify your account identity.
                            </p>
                        </div>
                    </div>

                    <x-text-input type="password" name="current_password" label="Your current password"
                        wire:model="current_password" x-ref="autofocus" placeholder="Enter your current password"
                        required />

                </section>

                {{-- New Password --}}
                <section class="space-y-4">

                    <div class="flex items-center gap-2">
                        <div class="flex items-center justify-center size-8 rounded-lg bg-brand/10 text-brand">
                            <x-lucide-key-round class="size-4" />
                        </div>

                        <div>
                            <h6 class="text-sm font-semibold text-heading">
                                New password
                            </h6>

                            <p class="text-xs text-body">
                                Choose a strong password for your account.
                            </p>
                        </div>
                    </div>

                    <x-text-input type="password" name="password" label="Your new password" wire:model="password"
                        placeholder="Enter your new password" required />

                    <x-text-input type="password" name="password_confirmation" label="Confirm new password"
                        wire:model="password_confirmation" placeholder="Re-enter your new password" required />

                </section>

                {{-- Security Information --}}
                <div
                    class="flex items-start gap-3 p-3 rounded-lg
                        border border-default bg-neutral-secondary-medium">

                    <x-lucide-shield-check class="size-4 shrink-0 text-body mt-0.5" />

                    <div class="space-y-1">
                        <p class="text-xs font-semibold text-heading">
                            Password security
                        </p>

                        <p class="text-xs text-body leading-relaxed">
                            Use a strong and unique password. Make sure your new
                            password matches the confirmation field.
                        </p>
                    </div>

                </div>

                {{-- Actions --}}
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-default">

                    <x-button type="button" label="Cancel" variant="secondary"
                        @click="$dispatch('close-modal', { name: 'editPasswordModal' })" />

                    <x-button type="submit" label="Update password" loading-label="Updating..." variant="primary"
                        target="update" />

                </div>

            </div>

        </x-form>
    </x-modal>

</div>
