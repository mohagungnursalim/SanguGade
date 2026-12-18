<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    @php($isLoginPage = request()->routeIs('login'))
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <link rel="manifest" href="{{ asset('site.webmanifest') }}?v=2">

        <meta name="theme-color" content="#0f172a">

        <meta name="mobile-web-app-capable" content="yes">

        <meta name="apple-mobile-web-app-capable" content="yes">

        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

        <meta name="apple-mobile-web-app-title" content="Sangu Gade">

        <link rel="apple-touch-icon" href="{{ asset('icons/launchericon-192x192.png') }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @if ($isLoginPage)
            <style>
                @keyframes manonda-pan {
                    0% { transform: scale(1.08) translate3d(0, 0, 0); }
                    100% { transform: scale(1.16) translate3d(-1.5%, -1%, 0); }
                }

                @media (prefers-reduced-motion: reduce) {
                    .manonda-background {
                        animation: none !important;
                        transform: scale(1.08);
                    }
                }
            </style>
        @endif
    </head>
    <body class="font-sans text-gray-900 antialiased">
        @if ($isLoginPage)
            <main class="relative flex min-h-screen flex-col items-center overflow-x-clip bg-slate-950 px-4 py-8 sm:px-6">
                <img src="{{ asset('img/Manonda.jpeg') }}" alt=""
                    class="manonda-background fixed inset-0 h-full w-full object-cover"
                    style="animation: manonda-pan 30s ease-in-out infinite alternate"
                    fetchpriority="high">
                <div class="pointer-events-none fixed inset-0 bg-gradient-to-br from-slate-950/80 via-slate-900/55 to-emerald-950/75"></div>
                <div class="pointer-events-none fixed inset-0 bg-[radial-gradient(ellipse_at_top_right,rgba(255,255,255,0.16),transparent_45%)]"></div>

                <div class="relative z-10 flex w-full max-w-6xl flex-1 flex-col items-center justify-center gap-8 lg:flex-row lg:justify-between lg:gap-16">
                    <section class="text-center text-white lg:max-w-xl lg:text-left">
                        <a href="/" wire:navigate class="inline-block rounded-2xl bg-white/95 px-9 pt-4 shadow-xl shadow-black/10 backdrop-blur">
                            <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
                        </a>
                        <div class="mt-5 hidden lg:block">
                            <p class="text-sm font-semibold uppercase tracking-[0.3em] text-emerald-200">
                                Kota Palu
                            </p>
                            <h1 class="mt-3 text-4xl font-bold leading-tight tracking-tight xl:text-5xl">
                                Selamat datang di Sangu Gade
                            </h1>
                            <p class="mt-4 max-w-lg text-lg leading-relaxed text-white/80">
                                Sistem Informasi Dan Monitoring Pengelolaan Pasar Kota Palu.
                            </p>
                        </div>
                    </section>

                    <section class="w-full sm:max-w-md" aria-label="Form masuk">
                        <div class="overflow-hidden rounded-2xl bg-white/95 px-6 py-7 shadow-2xl shadow-black/25 ring-1 ring-white/50 backdrop-blur-xl sm:px-8 sm:py-8">
                            <div class="mb-6">
                                <h2 class="text-2xl font-bold tracking-tight text-gray-900">Masuk</h2>
                                <p class="mt-1 text-sm text-gray-500">Gunakan akun Anda untuk melanjutkan.</p>
                            </div>
                            {{ $slot }}
                        </div>
                        <p class="mt-5 text-center text-xs text-white/75">
                            &copy; {{ date('Y') }} Sangu Gade &middot; Dinas Perdagangan dan Perindustrian Kota Palu
                        </p>
                    </section>
                </div>
                <p class="relative z-10 mt-6 text-center text-sm text-white/75">
                    Powered by
                    <a href="https://agsaciptasolusi.my.id" target="_blank" rel="noopener noreferrer" class="font-medium text-white hover:text-emerald-200">
                        Agsa Digital
                    </a>
                </p>
            </main>
        @else
            <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
                <div>
                    <a href="/" wire:navigate>
                        <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
                    </a>
                </div>

                <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg">
                    {{ $slot }}
                </div>
            </div>
        @endif

         <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('/sw.js')
                        .then(registration => {
                            console.log('PWA Service Worker aktif:', registration.scope);
                        })
                        .catch(error => {
                            console.error('PWA Service Worker gagal:', error);
                        });
                });
            }
        </script>
    </body>
</html>
