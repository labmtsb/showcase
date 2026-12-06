<?php

use Livewire\Component;

new class extends Component {
    public function logout()
    {
        Auth::logout();

        session()->regenerate();

        session()->flash('response', [
            'type' => 'success',
            'msg' => 'Successfully signed out.',
        ]);

        $this->redirectIntended(route('login'), navigate: true);
    }
};
?>

<div class="flex items-center ms-3" x-data="{ openUserMenu: false }">
    <div class="relative">
        <button type="button"
            class="flex text-sm bg-gray-800 rounded-full focus:ring-4 focus:ring-gray-300 dark:focus:ring-gray-600"
            @click="openUserMenu = true">
            <span class="sr-only">Open user menu</span>
            <img class="w-8 h-8 rounded-full" src="{{ asset(Auth::user()->avatar) }}" alt="user photo">
        </button>


        <div x-show="openUserMenu" @click.outside="openUserMenu = false" x-transition x-cloak
            class="z-50 bg-neutral-primary-medium border border-default-medium rounded-base shadow-lg w-44 absolute top-12 right-0 mt-2">
            <div class="px-4 py-3 border-b border-default-medium" role="none">
                <p class="text-sm font-medium text-heading" role="none">
                    {{ Auth::user()->name }}
                </p>
                <p class="text-sm text-body truncate" role="none">
                    {{ Auth::user()->email }}
                </p>
            </div>
            <ul class="p-2 text-sm text-body font-medium" role="none">
                <li>
                    <button type="button" @click="$dispatch('open-modal', { name: 'logoutModal' })"
                        class="inline-flex items-center w-full p-2 hover:bg-neutral-tertiary-medium hover:text-heading rounded">
                        Sign out
                    </button>

                    <x-modal name="logoutModal" title="Sign out from your account"
                        description="You will need to sign in again to access your account." size="md">
                        <x-form livewire action="logout">

                            <div class="space-y-5">

                                {{-- Logout information --}}
                                <div
                                    class="flex items-start gap-3 rounded-lg border border-warning/20 bg-warning/5 p-4">
                                    <div
                                        class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-warning/10 text-warning">
                                        <x-lucide-log-out class="size-5" />
                                    </div>

                                    <div class="min-w-0">
                                        <h6 class="text-sm font-semibold text-heading">
                                            Are you sure you want to sign out?
                                        </h6>

                                        <p class="mt-1 text-xs leading-relaxed text-body">
                                            Your current session will end and you will be redirected to the login page.
                                        </p>
                                    </div>
                                </div>

                                {{-- Additional information --}}
                                <div class="flex items-center gap-2 text-xs text-body">
                                    <x-lucide-info class="size-4 shrink-0" />

                                    <span>
                                        Make sure any unfinished work has been saved before signing out.
                                    </span>
                                </div>

                            </div>

                            {{-- Footer --}}
                            <div
                                class="mt-6 flex flex-col-reverse gap-2 border-t border-default pt-4 sm:flex-row sm:justify-end">

                                <x-button type="button" label="Stay signed in" variant="secondary"
                                    @click="$dispatch('close-modal', { name: 'logoutModal' })" />

                                <x-button type="submit" label="Sign out" loading-label="Signing out..."
                                    variant="danger" target="logout" />

                            </div>

                        </x-form>
                    </x-modal>

                </li>


            </ul>
        </div>
    </div>
</div>
