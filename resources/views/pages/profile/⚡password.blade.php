<?php

use Livewire\Component;

new class extends Component {
    //
};
?>

<div>

    {{-- Header --}}
    <div class="mb-6">
        <div class="flex items-center gap-2 mb-2">
            <div class="flex items-center justify-center size-9 rounded-lg bg-brand/10 text-brand">
                <x-lucide-shield-check class="size-5" />
            </div>

            <h5 class="text-xl font-semibold tracking-tight text-heading">
                Account security
            </h5>
        </div>

        <p class="text-sm text-body">
            Manage your password and keep your account secure.
        </p>
    </div>

    {{-- Security Information --}}
    <div
        class="flex items-start gap-3 p-4 mb-6 rounded-lg
                border border-default bg-neutral-primary-soft">

        <div
            class="flex items-center justify-center size-9 shrink-0
                    rounded-lg bg-neutral-secondary-medium">
            <x-lucide-lock-keyhole class="size-4 text-body" />
        </div>

        <div class="min-w-0">
            <h6 class="text-sm font-semibold text-heading mb-1">
                Password protection
            </h6>

            <p class="text-xs text-body leading-relaxed">
                Use a strong and unique password to protect your account.
                Changing your password regularly helps maintain account security.
            </p>
        </div>

    </div>

    {{-- Edit Password Component --}}
    <div class="space-y-3">

        <div class="flex items-center gap-2">
            <x-lucide-key-round class="size-4 text-body" />

            <h6 class="text-sm font-semibold text-heading">
                Change password
            </h6>
        </div>

        <p class="text-xs text-body">
            Update your password used for authentication.
        </p>

        <livewire:pages::profile.edit-password />

    </div>

</div>
