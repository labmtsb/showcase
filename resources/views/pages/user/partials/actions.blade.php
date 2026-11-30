<div class="flex items-center justify-center gap-2">

    {{-- Edit --}}
    {{-- <a href="{{ route('users.edit', $user->id) }}" --}}
    <a href=""
        class="inline-flex items-center justify-center p-2 text-body bg-neutral-primary-soft border border-default rounded-lg hover:bg-neutral-secondary-medium transition"
        title="Edit user">
        <x-lucide-pencil class="w-4 h-4" />
    </a>

    {{-- Delete --}}
    <button type="button"
        wire:click="$dispatch('confirm-delete-user', {
            userId: {{ $user->id }},
            userName: '{{ $user->name }}'
        })"
        class="inline-flex items-center justify-center p-2 text-danger bg-neutral-primary-soft border border-default rounded-lg hover:bg-danger/10 transition cursor-pointer"
        title="Delete user">
        <x-lucide-trash-2 class="w-4 h-4" />
    </button>

</div>
