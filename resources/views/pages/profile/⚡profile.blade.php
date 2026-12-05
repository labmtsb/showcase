<?php

use Livewire\Component;

new class extends Component {
    //
};
?>


<div x-on:profile-updated.window="$wire.$island('profile').$refresh()">

    {{-- Header --}}
    <div class="mb-6">
        <div class="flex items-center gap-2 mb-2">
            <div class="flex items-center justify-center size-9 rounded-lg bg-brand/10 text-brand">
                <x-lucide-user-round class="size-5" />
            </div>

            <h5 class="text-xl font-semibold tracking-tight text-heading">
                Your profile
            </h5>
        </div>

        <p class="text-sm text-body">
            Here is your personal profile information.
        </p>
    </div>

    @island(name: 'profile', lazy: true)

        {{-- Placeholder --}}
        @placeholder
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 animate-pulse">

                @foreach (range(1, 4) as $item)
                    <div class="p-4 rounded-lg border border-default space-y-3">
                        <div class="flex items-center gap-2">
                            <div class="size-8 rounded-lg bg-neutral-secondary-medium"></div>
                            <div class="h-3 w-20 rounded bg-neutral-secondary-medium"></div>
                        </div>

                        <div class="h-5 w-3/4 rounded bg-neutral-secondary-medium"></div>
                    </div>
                @endforeach

            </div>
        @endplaceholder

        {{-- Profile Information --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

            {{-- NIS --}}
            <div class="p-4 rounded-lg border border-default bg-neutral-primary-soft">
                <div class="flex items-center gap-2 mb-3 text-body">
                    <div class="flex items-center justify-center size-8 rounded-lg bg-neutral-secondary-medium">
                        <x-lucide-id-card class="size-4" />
                    </div>

                    <dt class="text-xs font-medium uppercase tracking-wide">
                        NIS
                    </dt>
                </div>

                <dd class="text-sm font-semibold text-heading break-words">
                    {{ Auth::user()->nis ?: 'Not provided' }}
                </dd>
            </div>

            {{-- Name --}}
            <div class="p-4 rounded-lg border border-default bg-neutral-primary-soft">
                <div class="flex items-center gap-2 mb-3 text-body">
                    <div class="flex items-center justify-center size-8 rounded-lg bg-neutral-secondary-medium">
                        <x-lucide-user-round class="size-4" />
                    </div>

                    <dt class="text-xs font-medium uppercase tracking-wide">
                        Full name
                    </dt>
                </div>

                <dd class="text-sm font-semibold text-heading break-words">
                    {{ Auth::user()->name }}
                </dd>
            </div>

            {{-- Email --}}
            <div class="p-4 rounded-lg border border-default bg-neutral-primary-soft">
                <div class="flex items-center gap-2 mb-3 text-body">
                    <div class="flex items-center justify-center size-8 rounded-lg bg-neutral-secondary-medium">
                        <x-lucide-mail class="size-4" />
                    </div>

                    <dt class="text-xs font-medium uppercase tracking-wide">
                        Email address
                    </dt>
                </div>

                <dd class="text-sm font-semibold text-heading break-all">
                    {{ Auth::user()->email }}
                </dd>
            </div>

            {{-- Username --}}
            <div class="p-4 rounded-lg border border-default bg-neutral-primary-soft">
                <div class="flex items-center gap-2 mb-3 text-body">
                    <div class="flex items-center justify-center size-8 rounded-lg bg-neutral-secondary-medium">
                        <x-lucide-at-sign class="size-4" />
                    </div>

                    <dt class="text-xs font-medium uppercase tracking-wide">
                        Username
                    </dt>
                </div>

                <dd class="text-sm font-semibold text-heading break-all">
                    {{ '@' . Auth::user()->username }}
                </dd>
            </div>

        </div>

    @endisland

    {{-- Edit Profile --}}
    <div class="mt-6 pt-5 border-t border-default">
        <livewire:pages::profile.edit-profile />
    </div>
</div>
