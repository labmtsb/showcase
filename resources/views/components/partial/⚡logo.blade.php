<?php

use Livewire\Component;

new class extends Component {
    //
};
?>

<a href="/" {{ $attributes->class('flex items-center') }}>
    {{-- <span class="flex size-9 items-center justify-center rounded-xl bg-blue-600 text-white me-3">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M12 3 3 8l9 5 9-5-9-5Z" />
            <path d="m3 12 9 5 9-5" />
            <path d="m3 16 9 5 9-5" />
        </svg>
    </span> --}}

    <style>
        .showcase-logo .draw {
            stroke-dasharray: 40;
            stroke-dashoffset: 40;
        }

        .draw-1 {
            animation: write 4s linear infinite;
        }

        .draw-2 {
            animation: write 4s linear .3s infinite;
        }

        .draw-3 {
            animation: write 4s linear .6s infinite;
        }

        @keyframes write {
            0% {
                stroke-dashoffset: 40;
                opacity: 0;
            }

            20% {
                opacity: 1;
            }

            45% {
                stroke-dashoffset: 0;
                opacity: 1;
            }

            80% {
                stroke-dashoffset: 0;
                opacity: 1;
            }

            100% {
                stroke-dashoffset: -40;
                opacity: 0;
            }
        }
    </style>

    <span
        class="flex size-9 items-center justify-center rounded-xl text-white me-3
        bg-gradient-to-r
        from-blue-600
        via-indigo-500
        to-cyan-400
        bg-[length:200%_200%]
        animate-gradient-x
        rounded-2xl
        shadow-lg
        shadow-blue-500/30">
        <svg class="size-5 showcase-logo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round" stroke-linejoin="round">
            <path class="draw draw-1" d="M12 3 3 8l9 5 9-5-9-5Z" />
            <path class="draw draw-2" d="m3 12 9 5 9-5" />
            <path class="draw draw-3" d="m3 16 9 5 9-5" />
        </svg>
    </span>

    <span class="self-center text-lg text-heading font-semibold whitespace-nowrap">{{ config('app.name') }}</span>
</a>
