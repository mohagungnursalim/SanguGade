<div wire:poll.10s="checkForAnnouncement">
    @if ($currentAnnouncement)
        <div class="fixed inset-0 z-[100] flex items-center justify-center bg-black/70 p-4" role="dialog" aria-modal="true" aria-labelledby="information-popup-title">
            <section x-data="{ open: true }" x-show="open" x-transition
                class="relative w-full max-w-lg rounded-2xl bg-white p-6 text-center shadow-2xl dark:bg-gray-800 sm:p-8">
                <button type="button" x-on:click="open = false" wire:click="dismiss" aria-label="Tutup popup"
                    class="absolute right-3 top-3 rounded-full p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-700 dark:hover:text-white">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>

                <div class="mb-3 text-5xl" aria-hidden="true">📢</div>
                <h2 id="information-popup-title" class="text-xl font-bold text-gray-900 dark:text-white">Informasi</h2>
                <p class="mt-3 text-gray-700 dark:text-gray-200">
                    {{ $currentAnnouncement['message'] ?: 'Silakan lihat lampiran informasi berikut.' }}
                </p>

                @if ($currentAnnouncement['image'])
                    <img src="{{ $currentAnnouncement['image'] }}" alt="Lampiran informasi"
                        class="mx-auto mt-5 max-h-[55vh] w-auto max-w-full rounded-xl object-contain">
                @endif

                @if ($currentAnnouncement['audio'])
                    <audio controls autoplay class="mx-auto mt-5 w-full">
                        <source src="{{ $currentAnnouncement['audio'] }}">
                        Browser Anda tidak mendukung pemutar audio.
                    </audio>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                        Jika suara tidak otomatis diputar, tekan tombol putar.
                    </p>
                @endif

                <button type="button" x-on:click="open = false" wire:click="dismiss"
                    class="mt-6 rounded-lg bg-green-700 px-6 py-2.5 text-sm font-semibold text-white hover:bg-green-800">
                    Mengerti
                </button>
            </section>
        </div>
    @endif
</div>
