<?php

use Livewire\Component;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    public string $title = 'Login';

    // data form
    public string $email = '';
    public string $password = '';
    public bool $remember = false;

    public function login()
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'min:5'],
        ]);

        $attempt = Auth::attempt(
            [
                'email' => Str::of($this->email)->trim(),
                'password' => $this->password,
            ],
            $this->remember,
        );

        if (!$attempt) {
            session()->flash('response', [
                'type' => 'error',
                'msg' => 'Invalid email or password.',
            ]);

            return;
        }

        session()->regenerate();

        $this->redirectIntended(route('home'), navigate: true);
    }

    public function render()
    {
        return $this->view()->layout('layouts::guest');
    }

    public function rendering($view)
    {
        $view->layoutData([
            'title' => $this->title,
        ]);
    }
};
?>

<div>
    <div class="w-full h-screen flex flex-col items-center justify-center gap-4">

        <x-form livewire action="login"
            class="block w-100 bg-neutral-primary-soft block p-6 border border-default rounded-base shadow-xs">

            <div class="mb-10">
                <livewire:partial.logo class="scale-140 origin-left" />
            </div>

            <h5 class="text-sm font-semibold text-heading mb-6">Sign in to showcase panel</h5>

            @if (session('response'))
                <x-alert :type="session('response')['type']" dismissible>
                    {{ session('response')['msg'] }}
                </x-alert>
            @endif

            <x-text-input name="email" label="Your email" placeholder="id@lab.net" wire:model="email" required />

            <x-text-input name="password" label="Your password" type="password" wire:model="password" required />

            <x-checkbox name="remember" label="Remember me" wire:model="remember" />

            <x-button type="submit" label="Sign in" loading-label="Signing in..." target="login" full />
        </x-form>

        <style>
            .blob-1 {
                animation: float1 12s ease-in-out infinite;
            }

            .blob-2 {
                animation: float2 15s ease-in-out infinite;
            }

            .beam-a {
                animation: beamMove 8s linear infinite;
            }

            .beam-b {
                animation: beamMove 12s linear infinite;
            }

            @keyframes float1 {

                0%,
                100% {
                    transform: translate(0, 0);
                }

                50% {
                    transform: translate(80px, -40px);
                }
            }

            @keyframes float2 {

                0%,
                100% {
                    transform: translate(0, 0);
                }

                50% {
                    transform: translate(-100px, 60px);
                }
            }

            @keyframes beamMove {
                from {
                    transform: translateX(0);
                }

                to {
                    transform: translateX(calc(100vw + 500px));
                }
            }
        </style>

        <div class="fixed inset-0 -z-10 overflow-hidden bg-slate-950">
            <svg class="absolute inset-0 h-full w-full" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <!-- Grid -->
                    <pattern id="grid" width="40" height="40" patternUnits="userSpaceOnUse">
                        <path d="M 40 0 L 0 0 0 40" fill="none" stroke="rgb(255 255 255 / 0.05)" stroke-width="1" />
                    </pattern>

                    <!-- Glow -->
                    <filter id="blur">
                        <feGaussianBlur stdDeviation="25" />
                    </filter>

                    <!-- Beam gradient -->
                    <linearGradient id="beam1">
                        <stop offset="0%" stop-color="#3B82F6" stop-opacity="0" />
                        <stop offset="50%" stop-color="#3B82F6" stop-opacity="1" />
                        <stop offset="100%" stop-color="#3B82F6" stop-opacity="0" />
                    </linearGradient>

                    <linearGradient id="beam2">
                        <stop offset="0%" stop-color="#06B6D4" stop-opacity="0" />
                        <stop offset="50%" stop-color="#06B6D4" stop-opacity="1" />
                        <stop offset="100%" stop-color="#06B6D4" stop-opacity="0" />
                    </linearGradient>
                </defs>

                <!-- Grid -->
                <rect width="100%" height="100%" fill="url(#grid)" />

                <!-- Animated blobs -->
                {{-- <circle class="blob-1" cx="25%" cy="35%" r="180" fill="#2563EB" opacity="0.25"
                    filter="url(#blur)" /> --}}

                {{-- <circle class="blob-2" cx="75%" cy="60%" r="220" fill="#06B6D4" opacity="0.20"
                    filter="url(#blur)" /> --}}

                <!-- Moving beams -->
                <rect class="beam beam-a" x="-200" y="180" width="200" height="2" fill="url(#beam1)" />

                <rect class="beam beam-b" x="-300" y="420" width="300" height="2" fill="url(#beam2)" />
            </svg>
        </div>

    </div>
</div>
