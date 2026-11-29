<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Terjadi Kesalahan') - {{ config('app.name') }}</title>

    @vite('resources/css/app.css')
</head>

<body class="min-h-screen bg-gray-50 text-gray-900 dark:bg-gray-950 dark:text-white">

    <main class="relative flex min-h-screen items-center justify-center overflow-hidden px-6 py-12">

        {{-- Background decoration --}}
        <div class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute -top-40 left-1/2 h-96 w-96 -translate-x-1/2 rounded-full bg-blue-500/10 blur-3xl"></div>
            <div class="absolute -bottom-40 -right-20 h-96 w-96 rounded-full bg-purple-500/10 blur-3xl"></div>
        </div>

        <div class="relative w-full max-w-xl text-center">

            {{-- Brand --}}
            <a href="{{ url('/') }}" class="mb-12 inline-flex items-center gap-2 text-lg font-bold tracking-tight">
                <span class="flex size-9 items-center justify-center rounded-xl bg-blue-600 text-white">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 3 3 8l9 5 9-5-9-5Z" />
                        <path d="m3 12 9 5 9-5" />
                        <path d="m3 16 9 5 9-5" />
                    </svg>
                </span>

                {{ config('app.name', 'Showcase') }}
            </a>

            {{-- Error illustration --}}
            <div class="relative mx-auto mb-8 flex size-36 items-center justify-center">

                <div class="absolute inset-0 rounded-full bg-blue-500/10"></div>

                <div class="absolute inset-3 rounded-full border border-blue-500/20"></div>

                <div
                    class="relative flex size-24 items-center justify-center rounded-3xl border border-gray-200 bg-white shadow-xl shadow-gray-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">

                    <svg class="size-12 text-blue-600 dark:text-blue-400" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 8v4" />
                        <path d="M12 16h.01" />
                    </svg>

                </div>
            </div>

            {{-- Error code --}}
            <p class="mb-3 text-sm font-semibold uppercase tracking-[0.25em] text-blue-600 dark:text-blue-400">
                Error @yield('code')
            </p>

            {{-- Title --}}
            <h1 class="mb-4 text-3xl font-bold tracking-tight sm:text-4xl">
                @yield('message')
            </h1>

            {{-- Description --}}
            <p class="mx-auto mb-9 max-w-md text-sm leading-7 text-gray-500 dark:text-gray-400 sm:text-base">
                @yield('description')
            </p>

            {{-- Actions --}}
            <div class="flex flex-wrap items-center justify-center gap-3">

                <a href="{{ url('/') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/20 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-300 dark:focus:ring-blue-800">

                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="m3 10 9-7 9 7" />
                        <path d="M5 9v12h14V9" />
                        <path d="M9 21v-8h6v8" />
                    </svg>

                    Kembali ke beranda
                </a>

                <button type="button" onclick="history.back()"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-5 py-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 focus:outline-none focus:ring-4 focus:ring-gray-200 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:focus:ring-gray-800">

                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="m15 18-6-6 6-6" />
                    </svg>

                    Kembali
                </button>

            </div>

            {{-- Footer --}}
            <p class="mt-16 text-xs text-gray-400 dark:text-gray-600">
                &copy; {{ date('Y') }} {{ config('app.name', 'Showcase') }}.
                All rights reserved.
            </p>

        </div>
    </main>

</body>

</html>
