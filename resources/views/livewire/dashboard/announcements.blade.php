<div
    x-data="{
        deleteModalOpen: false,
        announcementToDelete: { id: null, message: '' },
        notify: { show: false, type: 'success', message: '', timer: null },
        showNotify(detail) {
            clearTimeout(this.notify.timer);
            this.notify.type = detail.type ?? 'success';
            this.notify.message = detail.message ?? '';
            this.notify.show = true;
            this.notify.timer = setTimeout(() => { this.notify.show = false; }, 3500);
        }
    }"
    x-on:keydown.escape.window="deleteModalOpen = false"
    x-on:announcement-form-reset.window="$el.querySelector('#image').value = ''; $el.querySelector('#audio').value = ''"
    x-on:notify.window="showNotify($event.detail)"
    class="mx-auto max-w-4xl space-y-6">
    <div x-cloak x-show="notify.show" x-transition
        class="fixed right-5 top-5 z-[100] flex items-center gap-3 rounded-lg px-5 py-3 text-sm font-medium text-white shadow-lg"
        :class="notify.type === 'success' ? 'bg-green-600' : 'bg-red-600'"
        role="alert">
        <i class="fa-solid" :class="notify.type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'" aria-hidden="true"></i>
        <span x-text="notify.message"></span>
    </div>

    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Informasi & Pengumuman</h1>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
            Tentukan penerima informasi. Pengumuman muncul sebagai popup saat penerima membuka aplikasi.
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

        <fieldset class="space-y-3">
            <legend class="mb-2 block text-sm font-medium text-gray-900 dark:text-white">Penerima</legend>
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" wire:model.live="sendToAll"
                    class="rounded border-gray-300 text-green-700 focus:ring-green-600">
                Kirim ke semua pengguna
            </label>

            @if (! $sendToAll)
                <div class="max-h-64 space-y-2 overflow-y-auto rounded-lg border border-gray-200 p-3 dark:border-gray-600">
                    @forelse ($users as $user)
                        <label wire:key="announcement-recipient-{{ $user->id }}"
                            class="flex items-start gap-2 text-sm text-gray-700 dark:text-gray-300">
                            <input type="checkbox" wire:model="selectedUsers" value="{{ $user->id }}"
                                class="mt-1 rounded border-gray-300 text-green-700 focus:ring-green-600">
                            <span>{{ $user->name }} <span class="text-gray-500">({{ $user->email }})</span></span>
                        </label>
                    @empty
                        <p class="text-sm text-gray-500">Belum ada pengguna.</p>
                    @endforelse
                </div>
                @error('selectedUsers') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                @error('selectedUsers.*') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            @endif
        </fieldset>

        <div class="grid gap-5 md:grid-cols-2">
            <div x-data="{
                isUploadingImage: false,
                imageUploadProgress: 0,
                selectedImagePreview: null,
                originalImageSize: '',
                compressedImageSize: '',
                clearImagePreview() {
                    if (this.selectedImagePreview) URL.revokeObjectURL(this.selectedImagePreview);
                    this.selectedImagePreview = null;
                    this.originalImageSize = '';
                    this.compressedImageSize = '';
                }
            }" x-on:announcement-form-reset.window="clearImagePreview()">
                <label for="image" class="mb-2 block text-sm font-medium text-gray-900 dark:text-white">
                    Gambar pendukung (opsional)
                </label>
                <div class="relative rounded-lg border-2 border-dashed border-gray-300 p-4 text-center transition hover:border-green-500 dark:border-gray-600">
                    <input id="image" type="file" accept="image/jpeg,image/png,image/webp"
                        x-on:change="
                            (async () => {
                                const file = $event.target.files[0];
                                const input = $event.target;
                                if (!file) return;

                                if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                                    input.value = '';
                                    $dispatch('notify', { type: 'error', message: 'File harus berupa gambar JPG, PNG, atau WEBP.' });
                                    return;
                                }
                                if (file.size > 5 * 1024 * 1024) {
                                    input.value = '';
                                    $dispatch('notify', { type: 'error', message: 'Ukuran gambar maksimal 5 MB.' });
                                    return;
                                }

                                isUploadingImage = true;
                                imageUploadProgress = 0;
                                try {
                                    clearImagePreview();
                                    originalImageSize = formatAnnouncementFileSize(file.size);
                                    const compressedFile = await compressAnnouncementImage(file);
                                    compressedImageSize = formatAnnouncementFileSize(compressedFile.size);
                                    selectedImagePreview = URL.createObjectURL(compressedFile);

                                    $wire.upload('image', compressedFile, () => {
                                        isUploadingImage = false;
                                        input.value = '';
                                    }, () => {
                                        isUploadingImage = false;
                                        imageUploadProgress = 0;
                                        input.value = '';
                                        clearImagePreview();
                                        $dispatch('notify', { type: 'error', message: 'Gagal mengunggah gambar pengumuman.' });
                                    }, (event) => {
                                        imageUploadProgress = event.detail.progress;
                                    });
                                } catch (error) {
                                    isUploadingImage = false;
                                    imageUploadProgress = 0;
                                    input.value = '';
                                    clearImagePreview();
                                    $dispatch('notify', { type: 'error', message: 'Gagal memproses kompresi gambar.' });
                                }
                            })()
                        "
                        class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                    <div x-show="!isUploadingImage">
                        <i class="fa-solid fa-cloud-arrow-up mb-1 text-2xl text-gray-300 dark:text-gray-500" aria-hidden="true"></i>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Klik untuk memilih gambar</p>
                        <p class="text-[10px] text-gray-400 dark:text-gray-500">JPG, PNG, WEBP — maksimal 5 MB</p>
                    </div>
                    <div x-cloak x-show="isUploadingImage" class="flex items-center justify-center gap-2 py-2 text-sm text-green-700 dark:text-green-400">
                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                        Mengunggah... <span x-text="imageUploadProgress"></span>%
                    </div>
                </div>
                <div x-cloak x-show="isUploadingImage && imageUploadProgress > 0" class="mt-2 h-1.5 w-full rounded-full bg-gray-200 dark:bg-gray-700">
                    <div class="h-1.5 rounded-full bg-green-600 transition-all duration-75"
                        :style="'width:' + imageUploadProgress + '%'"></div>
                </div>
                <div x-cloak x-show="selectedImagePreview" class="mt-3 flex items-center gap-3">
                    <img :src="selectedImagePreview" alt="Pratinjau gambar pengumuman"
                        class="h-20 w-20 rounded-lg border border-gray-200 object-cover dark:border-gray-600">
                    <div class="space-y-1">
                        <div class="space-y-0.5 text-[11px] text-gray-600 dark:text-gray-300">
                            <div>Asli: <span class="font-semibold" x-text="originalImageSize"></span></div>
                            <div>Kompres: <span class="font-semibold text-green-700 dark:text-green-400" x-text="compressedImageSize"></span></div>
                        </div>
                        <button type="button" wire:click="removeImage"
                            x-on:click="clearImagePreview(); $el.closest('div[x-data]').querySelector('input[type=file]').value = ''"
                            x-bind:disabled="isUploadingImage"
                            class="flex items-center gap-1 text-xs text-red-600 hover:text-red-700 disabled:opacity-50">
                            <i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus gambar
                        </button>
                    </div>
                </div>
                @error('image') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div x-data="{ audioMode: 'upload' }">
                <label for="audio" class="mb-2 block text-sm font-medium text-gray-900 dark:text-white">
                    Suara himbauan / audio (opsional)
                </label>
                <div class="mb-3 flex items-center justify-between gap-3 rounded-lg bg-gray-100 p-3 dark:bg-gray-700">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-200"
                        :class="audioMode === 'upload' ? 'text-green-700 dark:text-green-400' : ''">
                        Unggah file
                    </span>
                    <button type="button" role="switch" aria-label="Pilih mode rekam audio"
                        x-bind:aria-checked="(audioMode === 'record').toString()"
                        x-on:click="audioMode = audioMode === 'upload' ? 'record' : 'upload'"
                        class="relative inline-flex h-7 w-12 shrink-0 cursor-pointer items-center rounded-full transition-colors focus:outline-none focus:ring-4 focus:ring-green-300 dark:focus:ring-green-900"
                        :class="audioMode === 'record' ? 'bg-green-700' : 'bg-gray-400'"
                        title="Alihkan mode unggah atau rekam">
                        <span class="sr-only">Alihkan antara unggah audio dan rekam langsung</span>
                        <span aria-hidden="true"
                            class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform"
                            :class="audioMode === 'record' ? 'translate-x-6' : 'translate-x-1'"></span>
                    </button>
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-200"
                        :class="audioMode === 'record' ? 'text-green-700 dark:text-green-400' : ''">
                        Rekam suara
                    </span>
                </div>

                @push('scripts')
                <script>
                function formatAnnouncementFileSize(bytes) {
                    if (!bytes || bytes <= 0) return '0 KB';
                    return bytes < 1024 * 1024
                        ? (bytes / 1024).toFixed(1) + ' KB'
                        : (bytes / (1024 * 1024)).toFixed(2) + ' MB';
                }

                function compressAnnouncementImage(file, maxWidth = 1600, maxHeight = 1600, quality = 0.8) {
                    return new Promise((resolve, reject) => {
                        const objectUrl = URL.createObjectURL(file);
                        const image = new Image();

                        image.onload = () => {
                            URL.revokeObjectURL(objectUrl);
                            let { width, height } = image;
                            if (width > maxWidth || height > maxHeight) {
                                const ratio = Math.min(maxWidth / width, maxHeight / height);
                                width = Math.round(width * ratio);
                                height = Math.round(height * ratio);
                            }

                            const canvas = document.createElement('canvas');
                            canvas.width = width;
                            canvas.height = height;
                            const context = canvas.getContext('2d');
                            if (!context) {
                                resolve(file);
                                return;
                            }

                            const outputType = file.type === 'image/webp' ? 'image/webp' : 'image/jpeg';
                            if (file.type === 'image/png') {
                                context.fillStyle = '#ffffff';
                                context.fillRect(0, 0, width, height);
                            }
                            context.drawImage(image, 0, 0, width, height);
                            canvas.toBlob((blob) => {
                                if (!blob || blob.size >= file.size) {
                                    resolve(file);
                                    return;
                                }
                                const extension = outputType === 'image/webp' ? '.webp' : '.jpg';
                                const baseName = file.name.replace(/\.[^/.]+$/, '');
                                resolve(new File([blob], baseName + extension, {
                                    type: outputType,
                                    lastModified: Date.now(),
                                }));
                            }, outputType, quality);
                        };

                        image.onerror = () => {
                            URL.revokeObjectURL(objectUrl);
                            reject(new Error('Gagal memuat gambar untuk kompresi.'));
                        };
                        image.src = objectUrl;
                    });
                }
                </script>
                @endpush

                <div x-show="audioMode === 'upload'">
                    <input id="audio" type="file" wire:model="audio" accept="audio/mpeg,audio/wav,audio/ogg,audio/mp4,audio/webm,.mp3,.wav,.ogg,.m4a,.webm"
                        class="block w-full cursor-pointer rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">MP3, WAV, OGG, M4A, atau WEBM; maksimal 10 MB.</p>
                    @error('audio') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="audio" class="mt-1 text-sm text-gray-500">Mengunggah audio...</div>
                </div>

                <div x-data="announcementRecorder($wire)"
                    x-on:announcement-form-reset.window="clearPreview()"
                    x-show="audioMode === 'record'"
                    class="rounded-lg border border-gray-200 p-4 dark:border-gray-600">
                    <p class="text-sm font-medium text-gray-900 dark:text-white">Rekam suara langsung</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Izinkan akses mikrofon saat diminta. Durasi rekaman maksimal mengikuti batas unggah 10 MB.
                    </p>

                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <button type="button" x-show="state === 'idle'" x-on:click="start()"
                            class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">
                            <i class="fa-solid fa-microphone" aria-hidden="true"></i>
                            Mulai Rekam
                        </button>
                        <button type="button" x-cloak x-show="state === 'recording'" x-on:click="stop()"
                            class="inline-flex items-center gap-2 rounded-lg bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-900 dark:bg-gray-600 dark:hover:bg-gray-500">
                            <i class="fa-solid fa-stop" aria-hidden="true"></i>
                            Selesai Rekam
                        </button>
                        <span x-cloak x-show="state === 'recording'" class="inline-flex items-center gap-2 text-sm font-medium text-red-600 dark:text-red-400">
                            <span class="h-2.5 w-2.5 animate-pulse rounded-full bg-red-600"></span>
                            Sedang merekam...
                        </span>
                        <span x-cloak x-show="state === 'uploading'" class="text-sm text-gray-600 dark:text-gray-300">
                            Mengunggah hasil rekaman...
                        </span>
                    </div>

                    <div x-cloak x-show="previewUrl" class="mt-4 rounded-lg bg-gray-50 p-3 dark:bg-gray-700/50">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-medium text-gray-800 dark:text-gray-100">
                                Hasil rekaman: <span x-text="previewName"></span>
                            </p>
                            <span x-show="uploaded" class="inline-flex items-center gap-1 text-xs font-medium text-green-700 dark:text-green-400">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                Siap dilampirkan
                            </span>
                        </div>
                        <audio x-bind:src="previewUrl" controls preload="metadata" class="mt-2 w-full"></audio>
                    </div>

                    <p x-cloak x-show="error" x-text="error" role="alert" class="mt-3 text-sm text-red-600 dark:text-red-400"></p>
                </div>
            </div>
        </div>

        <button type="submit" wire:loading.attr="disabled" wire:target="publish,image,audio"
            class="inline-flex items-center rounded-lg bg-green-700 px-5 py-2.5 text-sm font-medium text-white hover:bg-green-800 disabled:opacity-50">
            <i class="fa-solid fa-paper-plane me-2" aria-hidden="true"></i>
            Kirim Pengumuman
        </button>
    </form>

    <section class="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
        <h2 class="mb-4 text-lg font-semibold text-gray-900 dark:text-white">Riwayat kiriman terbaru</h2>
        @forelse ($announcements as $announcement)
            <article wire:key="announcement-{{ $announcement->id }}" class="border-t border-gray-200 py-4 first:border-0 first:pt-0 dark:border-gray-700">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm font-medium text-gray-900 dark:text-white">
                        {{ $announcement->message ?: '' }}
                    </p>
                    <time class="text-xs text-gray-500 dark:text-gray-400">{{ $announcement->created_at->format('d M Y, H:i') }}</time>
                </div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Dikirim oleh {{ $announcement->sender?->name ?? 'Admin' }}</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Penerima:
                    {{ $announcement->send_to_all ? 'Semua pengguna' : $announcement->recipients->pluck('name')->join(', ') }}
                </p>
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
                    <button type="button"
                        x-on:click="announcementToDelete = { id: {{ $announcement->id }}, message: @js($announcement->message ?: '') }; deleteModalOpen = true"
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

    <div
        x-cloak
        x-show="deleteModalOpen"
        x-transition.opacity
        x-on:click.self="deleteModalOpen = false"
        class="fixed inset-0 z-[110] flex items-center justify-center bg-gray-950/60 p-4 backdrop-blur-sm"
        role="presentation">
        <section
            x-show="deleteModalOpen"
            x-transition
            x-on:click.stop
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="delete-announcement-title"
            aria-describedby="delete-announcement-description"
            class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-800">
            <div class="flex items-start gap-4 border-b border-gray-100 p-6 dark:border-gray-700">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600 dark:bg-red-950 dark:text-red-400">
                    <i class="fa-solid fa-trash-can text-lg" aria-hidden="true"></i>
                </div>
                <div class="min-w-0">
                    <h2 id="delete-announcement-title" class="text-lg font-semibold text-gray-900 dark:text-white">
                        Hapus pengumuman?
                    </h2>
                    <p class="mt-1 break-words text-sm text-gray-600 dark:text-gray-300" x-text="announcementToDelete.message"></p>
                </div>
            </div>

            <div class="p-6 pt-4">
                <p id="delete-announcement-description" class="text-sm leading-6 text-gray-600 dark:text-gray-300">
                    Pengumuman ini akan dihapus permanen dan tidak akan ditampilkan lagi. File gambar dan audio lampiran juga akan dihapus.
                </p>
                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-center">
                    <button type="button" x-on:click="deleteModalOpen = false"
                        class="inline-flex justify-center rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-200 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus:ring-gray-700">
                        Batal
                    </button>
                    <button type="button"
                        x-on:click="deleteModalOpen = false; $wire.deleteAnnouncement(announcementToDelete.id)"
                        class="inline-flex justify-center rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-4 focus:ring-red-300 dark:focus:ring-red-900">
                        Ya, hapus pengumuman
                    </button>
                </div>
            </div>
        </section>
    </div>
</div>
