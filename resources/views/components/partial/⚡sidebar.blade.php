<?php

use Livewire\Component;

new class extends Component {
    //
};
?>


<div>
    @auth
        <aside x-data="{ open: false }" @toggle-sidebar.window="open = !open" @keydown.escape.window="open = false"
            class="fixed inset-y-0 start-0 z-40 w-64
                   transition-transform duration-300 ease-in-out
                   -translate-x-full sm:translate-x-0"
            :class="{ 'translate-x-0': open }" aria-label="Sidebar">
            <div
                class="flex h-full min-h-0 flex-col
                       border-e border-default
                       bg-neutral-primary-soft">

                {{-- Header: Logo --}}
                <div class="shrink-0 px-4 pt-5 pb-4">
                    <livewire:partial.logo />
                </div>

                {{-- Navigation: Scrollable --}}
                <nav class="min-h-0 flex-1 overflow-y-auto
                           overscroll-contain px-3 pb-4"
                    aria-label="Main navigation">
                    <ul class="space-y-2 font-medium">
                        <livewire:partial.navlink />
                    </ul>

                    @role('admin')
                        <div class="my-4 border-t border-default"></div>

                        <ul class="space-y-2 font-medium">
                            <livewire:partial.navadmin />
                        </ul>
                    @endrole
                </nav>

                {{-- Footer: Storage Usage --}}
                <div class="shrink-0 border-t border-default
                           bg-neutral-primary-soft px-3 py-3">
                    <livewire:partial.storage-usage class="w-full" />
                </div>

            </div>
        </aside>
    @endauth
</div>
