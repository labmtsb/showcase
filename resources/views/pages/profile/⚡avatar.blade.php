<?php

use Livewire\Component;

new class extends Component {
    //
};
?>


<div x-on:avatar-updated.window="$wire.$island('avatar').$refresh()">

    {{-- Header --}}
    <div class="mb-6">
        <div class="flex items-center gap-2 mb-2">
            <div class="flex items-center justify-center size-9 rounded-lg bg-brand/10 text-brand">
                <x-lucide-user-round class="size-5" />
            </div>

            <h5 class="text-xl font-semibold tracking-tight text-heading">
                Your avatar
            </h5>
        </div>

        <p class="text-sm text-body">
            Manage your profile picture and personalize your account.
        </p>
    </div>

    {{-- Avatar Preview --}}
    <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5 mb-6">

        <div class="relative shrink-0">

            @island(name: 'avatar', lazy: true)

                {{-- Placeholder --}}
                @placeholder
                    <div
                        class="size-32 sm:size-36 rounded-full
                                    bg-neutral-secondary-medium
                                    animate-pulse">
                    </div>
                @endplaceholder

                {{-- Avatar --}}
                <img src="{{ asset(Auth::user()->avatar) }}" alt="{{ Auth::user()->name }} avatar"
                    class="size-32 sm:size-36 rounded-full object-cover
                               border-4 border-default shadow-sm">

            @endisland

            {{-- Online Indicator --}}
            <div
                class="absolute bottom-1 right-1 size-5
                            rounded-full bg-green-500
                            border-4 border-[var(--color-card)]">
            </div>

        </div>

        {{-- Avatar Information --}}
        <div class="flex-1 min-w-0 text-center sm:text-left space-y-2">

            <div>
                <h6 class="text-base font-semibold text-heading truncate">
                    {{ Auth::user()->name }}
                </h6>

                <p class="text-sm text-body break-all">
                    {{ Auth::user()->email }}
                </p>
            </div>

            <div class="flex flex-wrap justify-center sm:justify-start gap-2 pt-1">

                <span
                    class="inline-flex items-center gap-1.5
                                 px-2.5 py-1 rounded-full
                                 bg-neutral-secondary-medium
                                 text-xs font-medium text-body">
                    <x-lucide-image class="size-3.5" />
                    Profile picture
                </span>

            </div>

            <p class="text-xs text-body leading-relaxed">
                Your avatar is displayed throughout your profile and application.
            </p>

        </div>

    </div>

    {{-- Divider --}}
    <div class="border-t border-default my-5"></div>

    {{-- Avatar Management --}}
    <div class="space-y-3">

        <div class="flex items-center gap-2">
            <x-lucide-camera class="size-4 text-body" />

            <h6 class="text-sm font-semibold text-heading">
                Manage your avatar
            </h6>
        </div>

        <p class="text-xs text-body">
            Upload a new image to update your profile picture.
        </p>

        <livewire:pages::profile.edit-avatar />

    </div>

</div>
