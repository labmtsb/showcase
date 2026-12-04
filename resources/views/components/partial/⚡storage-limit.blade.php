<?php

use Livewire\Component;

new class extends Component {
    //
};
?>

<div {{ $attributes }}>
    <div id="alert-additional-content-1"
        class="p-4 mb-4 text-sm text-fg-brand-strong rounded-base bg-brand-softer border border-brand-subtle mt-4"
        role="alert">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center">
                <h3 class="font-medium truncate">{{ Auth::user()->name }}</h3>
            </div>

        </div>
        <div class="mb-1 text-xs text-heading">Storage limit</div>
        <div class="w-full bg-neutral-quaternary rounded-full h-2.5">
            <div class="bg-brand h-2.5 rounded-full" style="width: 45%"></div>
        </div>
        <span class="text-xs">45MB/100MB</span>

    </div>
</div>
