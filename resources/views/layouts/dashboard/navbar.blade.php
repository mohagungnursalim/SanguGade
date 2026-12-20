<nav
    x-data="{ profilePhotoUrl: @js(Auth::user()->profile_photo_url) }"
    x-on:profile-photo-updated.window="profilePhotoUrl = $event.detail.url"
    class="fixed top-0 z-50 w-full bg-white border-b border-gray-200 dark:bg-gray-800 dark:border-gray-700"
>
    <div class="px-3 py-3 lg:px-5 lg:pl-3">
        <div class="flex items-center justify-between">
            <div class="flex items-center justify-start rtl:justify-end">
                <button @click="sidebarOpen = !sidebarOpen" aria-controls="logo-sidebar"
                    type="button"
                    class="inline-flex items-center p-2 text-sm text-gray-500 rounded-lg {{ request()->routeIs('dashboard') ? '' : 'xl:hidden' }} hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200 dark:text-gray-400 dark:hover:bg-gray-700 dark:focus:ring-gray-600"
                    :aria-expanded="sidebarOpen.toString()"
                    :aria-label="sidebarOpen ? 'Tutup sidebar' : 'Buka sidebar'">
                    <span class="sr-only" x-text="sidebarOpen ? 'Tutup sidebar' : 'Buka sidebar'"></span>
                    <svg class="w-6 h-6" aria-hidden="true" fill="currentColor" viewBox="0 0 20 20"
                        xmlns="http://www.w3.org/2000/svg">
                        <path clip-rule="evenodd" fill-rule="evenodd"
                            d="M2 4.75A.75.75 0 012.75 4h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 4.75zm0 10.5a.75.75 0 01.75-.75h7.5a.75.75 0 010 1.5h-7.5a.75.75 0 01-.75-.75zM2 10a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 10z">
                        </path>
                    </svg>
                </button>
                <a href="/dashboard" class="flex items-center gap-2 ms-2 md:me-24">
                    {{-- Logo --}}
                    <img src="{{ asset('img/KotaPalu.png') }}" alt="Logo Kota Palu"
                        class="h-8 w-auto sm:h-10">
                    <span
                        class="self-center text-green-600 text-xl font-semibold sm:text-2xl whitespace-nowrap dark:text-green-500">Sangu Gade</span>
                </a>
            </div>
            <div class="flex items-center" x-data="{ darkMode: localStorage.getItem('dark') === 'true' }"
                x-init="$watch('darkMode', val => localStorage.setItem('dark', val));" :class="darkMode ? 'dark' : ''">

                <!-- 🌙 Dark Mode Toggle -->
                <button @click="$store.theme.toggle()" class="mr-3 flex items-center justify-center w-9 h-9 rounded-full
                          hover:bg-gray-400
                        focus:ring-4 focus:ring-gray-300" aria-label="Toggle dark mode">
                    <span x-show="!$store.theme.dark" x-cloak>🌙</span>
                    <span x-show="$store.theme.dark" x-cloak>☀️</span>
                </button>
                <!-- User dropdown -->
                <div class="flex items-center ms-3" x-data="{ showLogoutConfirm: false }"
                    x-on:keydown.escape.window="showLogoutConfirm = false">
                    <div>
                        <button type="button"
                            class="flex items-center justify-center rounded-full bg-gradient-to-br from-[#d9231f] via-[#29166f] to-[#00843d] p-2 text-sm shadow-md ring-2 ring-white/70 transition hover:shadow-lg focus:outline-none focus:ring-4 focus:ring-purple-300 dark:ring-gray-700 dark:focus:ring-purple-500"
                            aria-expanded="false" data-dropdown-toggle="dropdown-user">
                            <span class="sr-only">Open user menu</span>
                            <img x-show="profilePhotoUrl" x-bind:src="profilePhotoUrl"
                                alt="Foto profil {{ Auth::user()->name }}" class="h-7 w-7 rounded-full object-cover">
                            <svg x-show="!profilePhotoUrl" class="h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path
                                    d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0 2c-4.42 0-8 2.24-8 5v3h16v-3c0-2.76-3.58-5-8-5Z" />
                            </svg>
                        </button>
                    </div>
                    <div class="z-50 hidden my-4 w-72 overflow-hidden rounded-2xl border border-gray-100 bg-white text-base shadow-xl shadow-gray-900/10 dark:border-gray-600 dark:bg-gray-700" id="dropdown-user">
                        <div class="bg-gradient-to-br from-[#d9231f] via-[#29166f] to-[#00843d] px-5 py-5 text-white">
                            <div class="mb-3 flex h-11 w-11 items-center justify-center overflow-hidden rounded-full bg-white/20 ring-1 ring-white/40">
                                <img x-show="profilePhotoUrl" x-bind:src="profilePhotoUrl"
                                    alt="Foto profil {{ Auth::user()->name }}" class="h-full w-full object-cover">
                                <svg x-show="!profilePhotoUrl" class="h-6 w-6" xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path
                                        d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0 2c-4.42 0-8 2.24-8 5v3h16v-3c0-2.76-3.58-5-8-5Z" />
                                </svg>
                            </div>
                            <p class="truncate font-semibold">{{ Auth::user()->name }}</p>
                            <p class="mt-0.5 truncate text-sm text-white/80">{{ Auth::user()->email }}</p>
                        </div>

                        <ul class="space-y-1 p-2" role="none">
                            <li>
                                <a href="{{ route('dashboard') }}"
                                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-indigo-50 hover:text-indigo-700 dark:text-gray-200 dark:hover:bg-gray-600 dark:hover:text-white">
                                    <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V10Z" />
                                    </svg>
                                    Dashboard
                                </a>
                            </li>
                            <li>
                                <a wire:navigate href="{{ route('dashboard.profile') }}"
                                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-indigo-50 hover:text-indigo-700 dark:text-gray-200 dark:hover:bg-gray-600 dark:hover:text-white">
                                    <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <circle cx="12" cy="8" r="4" />
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M5 21a7 7 0 0 1 14 0" />
                                    </svg>
                                    Profil
                                </a>
                            </li>
                            <li class="mt-1 border-t border-gray-100 pt-1 dark:border-gray-600">
                                    <button type="button" @click="showLogoutConfirm = true"
                                        class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-red-600 transition hover:bg-red-50 dark:text-red-400 dark:hover:bg-gray-600">
                                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" />
                                        </svg>
                                        Keluar Sistem
                                    </button>
                            </li>
                        </ul>
                    </div>

                    <div x-cloak x-show="showLogoutConfirm"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="fixed inset-0 z-[100] flex items-center justify-center bg-gray-950/60 p-4 backdrop-blur-sm"
                        role="dialog" aria-modal="true" aria-labelledby="logout-confirm-title"
                        @click.self="showLogoutConfirm = false">
                        <div x-show="showLogoutConfirm"
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="translate-y-3 scale-95 opacity-0"
                            x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="translate-y-0 scale-100 opacity-100"
                            x-transition:leave-end="translate-y-3 scale-95 opacity-0"
                            class="w-full max-w-sm overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-800">
                            <div class="flex justify-center pt-6">
                                <div class="flex h-14 w-14 items-center justify-center rounded-full bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400">
                                    <svg class="h-7 w-7" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" />
                                    </svg>
                                </div>
                            </div>
                            <div class="px-6 pb-6 pt-4 text-center">
                                <h2 id="logout-confirm-title" class="text-lg font-semibold text-gray-900 dark:text-white">
                                    Keluar dari sistem?
                                </h2>
                                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                    Anda akan keluar dari akun dan perlu masuk kembali untuk mengakses dashboard.
                                </p>
                                <div class="mt-6 flex justify-center gap-3">
                                    <button type="button" @click="showLogoutConfirm = false"
                                        class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus:ring-gray-700">
                                        Batal
                                    </button>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit"
                                            class="rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-4 focus:ring-red-300 dark:focus:ring-red-900">
                                            Ya, keluar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</nav>
