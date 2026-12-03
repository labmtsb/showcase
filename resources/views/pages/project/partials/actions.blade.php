<?php

use App\Services\IdEncoderService;

?>

<div class="inline-flex rounded-base shadow-xs -space-x-px" role="group">

    {{-- Likes and Comments --}}
    <a href="{{ route('like.comment', ['id' => app(IdEncoderService::class)->encode($project->id)]) }}"
        wire:navigate.hover
        class="min-w-30 flex items-center justify-center gap-4 cursor-pointer me-2 text-white bg-gradient-to-br from-pink-500 to-orange-400 hover:bg-gradient-to-bl focus:ring-4 focus:outline-none focus:ring-pink-200 dark:focus:ring-pink-800 font-medium rounded-full text-sm px-3 py-2 text-center leading-5">
        <span class="inline-flex gap-1 items-center ">
            <x-lucide-heart class="w-4 h-4 transition-transform duration-200 group-hover:scale-110 fill-current" />
            <span>{{ $project->likes }}</span>
        </span>

        <span class="inline-flex gap-1 items-center">
            <x-lucide-message-circle
                class="w-4 h-4 transition-transform duration-200 group-hover:scale-110 fill-current" />
            <span>{{ $project->comments }}</span>
        </span>
    </a>


    {{-- View --}}
    <a href="{{ route('preview', ['id' => app(IdEncoderService::class)->encode($project->id)]) }}" type="button"
        wire:navigate.hover
        class="cursor-pointer text-body bg-neutral-primary-soft border border-default hover:bg-neutral-secondary-medium font-medium rounded-s-base text-sm px-3 py-2">
        Preview
    </a>

    {{-- Manage --}}
    <a href="{{ route('manage', ['id' => app(IdEncoderService::class)->encode($project->id)]) }}" type="button"
        wire:navigate.hover
        class="cursor-pointer text-body bg-neutral-primary-soft border border-default hover:bg-neutral-secondary-medium font-medium text-sm px-3 py-2">
        Manage
    </a>

    {{-- Delete --}}
    <button type="button"
        wire:click="$dispatch('confirm-delete-project', {
            projectId: {{ $project->id }},
            projectName: '{{ $project->project_name }}'
        })"
        class="cursor-pointer text-red-600 bg-neutral-primary-soft border border-default hover:bg-red-50 dark:hover:bg-red-950/30 font-medium rounded-e-base text-sm px-3 py-2">
        Delete
    </button>

</div>
