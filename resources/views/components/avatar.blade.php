@php
    $avatarUrl = $user->avatar ? asset($user->avatar) : null;
@endphp

<div class="flex items-center">
    @if ($avatarUrl)
        <img src="{{ asset($avatarUrl) }}" alt="{{ $user->name }}"
            class="w-10 h-10 rounded-full object-cover border border-default">
    @else
        <div
            class="w-10 h-10 rounded-full bg-neutral-secondary-medium flex items-center justify-center border border-default">
            <span class="text-sm font-semibold text-body">
                {{ strtoupper(mb_substr($user->name, 0, 1)) }}
            </span>
        </div>
    @endif
</div>
