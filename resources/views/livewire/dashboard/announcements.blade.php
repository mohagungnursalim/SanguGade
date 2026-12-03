<div class="mx-auto max-w-4xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Informasi & Pengumuman</h1>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
            Informasi yang dikirim akan muncul sebagai popup untuk semua pengguna saat mereka membuka aplikasi.
        </p>
    </div>

    <form wire:submit="publish" class="space-y-5 rounded-lg bg-white p-6 shadow dark:bg-gray-800">
        <div>
            <label for="message" class="mb-2 block text-sm font-medium text-gray-900 dark:text-white">
                Isi informasi
            </label>
            <textarea id="message" wire:model="message" rows="3" maxlength="500"
                placeholder="Contoh: Pelayanan tutup sementara pada hari Jumat."
                class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-3 text-sm text-gray-900 focus:border-green-500 focus:ring-green-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"></textarea>
            @error('message') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-5 md:grid-cols-2">
            <div>
                <label for="image" class="mb-2 block text-sm font-medium text-gray-900 dark:text-white">
                    Gambar pendukung (opsional)
                </label>
                <input id="image" type="file" wire:model="image" accept="image/*"
                    class="block w-full cursor-pointer rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Maksimal 5 MB.</p>
                @error('image') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                <div wire:loading wire:target="image" class="mt-1 text-sm text-gray-500">Mengunggah gambar...</div>
            </div>

            <div>
                <label for="audio" class="mb-2 block text-sm font-medium text-gray-900 dark:text-white">
                    Suara ketawa / audio (opsional)
                </label>
                <input id="audio" type="file" wire:model="audio" accept="audio/mpeg,audio/wav,audio/ogg,audio/mp4,.mp3,.wav,.ogg,.m4a"
                    class="block w-full cursor-pointer rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">MP3, WAV, OGG, atau M4A; maksimal 10 MB.</p>
                @error('audio') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                <div wire:loading wire:target="audio" class="mt-1 text-sm text-gray-500">Mengunggah audio...</div>
            </div>
        </div>

        <button type="submit" wire:loading.attr="disabled" wire:target="publish,image,audio"
            class="inline-flex items-center rounded-lg bg-green-700 px-5 py-2.5 text-sm font-medium text-white hover:bg-green-800 disabled:opacity-50">
            <i class="fa-solid fa-paper-plane me-2" aria-hidden="true"></i>
            Kirim ke Semua Pengguna
        </button>
    </form>

    <section class="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
        <h2 class="mb-4 text-lg font-semibold text-gray-900 dark:text-white">Riwayat kiriman terbaru</h2>
        @forelse ($announcements as $announcement)
            <article wire:key="announcement-{{ $announcement->id }}" class="border-t border-gray-200 py-4 first:border-0 first:pt-0 dark:border-gray-700">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm font-medium text-gray-900 dark:text-white">
                        {{ $announcement->message ?: 'Informasi terkirim' }}
                    </p>
                    <time class="text-xs text-gray-500 dark:text-gray-400">{{ $announcement->created_at->format('d M Y, H:i') }}</time>
                </div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Dikirim oleh {{ $announcement->sender?->name ?? 'Admin' }}</p>
                <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
                    <div class="flex flex-wrap items-end gap-4">
                        @if ($announcement->image_path)
                            <img src="{{ asset('storage/'.$announcement->image_path) }}" alt="Gambar pendukung informasi" class="max-h-40 rounded-lg object-contain">
                        @endif
                        @if ($announcement->audio_path)
                            <audio controls preload="none" class="w-full max-w-sm">
                                <source src="{{ asset('storage/'.$announcement->audio_path) }}">
                            </audio>
                        @endif
                    </div>
                    <button type="button" wire:click="deleteAnnouncement({{ $announcement->id }})"
                        wire:confirm="Hapus riwayat informasi ini? Informasi tidak akan muncul lagi dan file lampirannya ikut dihapus."
                        wire:loading.attr="disabled"
                        class="inline-flex items-center rounded-lg border border-red-300 px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50 disabled:opacity-50 dark:border-red-700 dark:text-red-400 dark:hover:bg-red-950">
                        <i class="fa-solid fa-trash me-2" aria-hidden="true"></i>
                        Hapus
                    </button>
                </div>
            </article>
        @empty
            <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada informasi yang dikirim.</p>
        @endforelse
    </section>
</div>
