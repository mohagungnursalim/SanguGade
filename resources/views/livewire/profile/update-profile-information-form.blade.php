<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $email = '';

    public $photo = null;

    public int $photoInputKey = 0;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.string' => 'Nama harus berupa teks.',
            'name.max' => 'Nama tidak boleh lebih dari 255 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.string' => 'Alamat email harus berupa teks.',
            'email.lowercase' => 'Alamat email harus menggunakan huruf kecil.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email tidak boleh lebih dari 255 karakter.',
            'email.unique' => 'Alamat email sudah digunakan.',
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->name = $user->name;
        $this->email = $user->email;

        $this->dispatch('profile-updated', name: $user->name);
    }

    public function updateProfilePhoto(): void
    {
        $this->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'photo.required' => 'Pilih foto profil terlebih dahulu.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto tidak boleh lebih dari 5 MB.',
        ]);

        $user = Auth::user();
        $oldPhotoPath = $user->profile_photo_path;
        $newPhotoPath = $this->photo->store('profile-photos', 'public');

        if (! $newPhotoPath) {
            throw new \RuntimeException('Foto profil gagal disimpan.');
        }

        $user->profile_photo_path = $newPhotoPath;
        $user->save();

        $disk = Storage::disk('public');

        if ($oldPhotoPath && $disk->exists($oldPhotoPath) && ! $disk->delete($oldPhotoPath)) {
            logger()->warning('Foto profil lama gagal dihapus setelah foto baru disimpan.', [
                'user_id' => $user->id,
                'path' => $oldPhotoPath,
            ]);
        }

        $this->photo = null;
        $this->photoInputKey++;
        $this->dispatch('profile-photo-updated', url: $user->profile_photo_url);
    }

    public function clearSelectedPhoto(): void
    {
        $this->photo = null;
        $this->photoInputKey++;
        $this->resetValidation('photo');
        $this->dispatch('profile-photo-cleared');
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-white">
            Informasi Profil
        </h2>

        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            Perbarui foto, nama, dan alamat email akun Anda.
        </p>
    </header>

    <div
        class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-center"
        x-data="{
            selectedPhoto: null,
            localPhotoPreview: null,
            originalSizeLabel: '',
            compressedSizeLabel: '',
            uploadProgress: 0,
            isUploading: false,
            isSaving: false,
            isClearing: false,
            uploadError: null,
            formatFileSize(bytes) {
                return bytes < 1024 * 1024
                    ? (bytes / 1024).toFixed(0) + ' KB'
                    : (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            },
            async compressPhoto(file) {
                const objectUrl = URL.createObjectURL(file);

                try {
                    const image = await new Promise((resolve, reject) => {
                        const element = new Image();
                        element.onload = () => resolve(element);
                        element.onerror = () => reject(new Error('Gagal memuat gambar.'));
                        element.src = objectUrl;
                    });

                    let { width, height } = image;
                    const maxDimension = 1600;
                    if (width > maxDimension || height > maxDimension) {
                        const ratio = Math.min(maxDimension / width, maxDimension / height);
                        width = Math.round(width * ratio);
                        height = Math.round(height * ratio);
                    }

                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;

                    const context = canvas.getContext('2d');
                    if (!context) throw new Error('Canvas tidak dapat digunakan.');

                    const outputType = file.type === 'image/webp' ? 'image/webp' : 'image/jpeg';
                    if (file.type === 'image/png') {
                        context.fillStyle = '#ffffff';
                        context.fillRect(0, 0, width, height);
                    }
                    context.drawImage(image, 0, 0, width, height);

                    const blob = await new Promise((resolve, reject) => {
                        canvas.toBlob(
                            result => result ? resolve(result) : reject(new Error('Gagal mengompres gambar.')),
                            outputType,
                            0.8
                        );
                    });

                    const extension = outputType === 'image/webp' ? '.webp' : '.jpg';
                    const baseName = file.name.replace(/\.[^/.]+$/, '');

                    return new File([blob], baseName + extension, {
                        type: outputType,
                        lastModified: Date.now(),
                    });
                } finally {
                    URL.revokeObjectURL(objectUrl);
                }
            },
            async uploadSelectedPhoto() {
                if (!this.selectedPhoto || this.isUploading || this.isSaving || this.isClearing) return;

                this.isUploading = true;
                this.uploadError = null;
                this.uploadProgress = 0;

                try {
                    const compressedPhoto = await this.compressPhoto(this.selectedPhoto);
                    this.compressedSizeLabel = this.formatFileSize(compressedPhoto.size);
                    if (compressedPhoto.size > 5 * 1024 * 1024) {
                        throw new Error('Ukuran foto setelah dikompres masih lebih dari 5 MB.');
                    }

                    $wire.upload(
                        'photo',
                        compressedPhoto,
                        () => {
                            this.isSaving = true;
                            this.isUploading = false;
                            this.uploadProgress = 0;
                            $wire.call('updateProfilePhoto')
                                .catch(error => {
                                    console.error('Gagal memperbarui foto profil.', error);
                                    this.uploadError = 'Foto gagal disimpan. Silakan coba lagi.';
                                })
                                .finally(() => {
                                    this.isSaving = false;
                                });
                        },
                        () => {
                            this.isUploading = false;
                            this.uploadProgress = 0;
                            this.uploadError = 'Foto gagal diunggah. Silakan coba lagi.';
                        },
                        event => this.uploadProgress = Math.min(100, Math.max(0, event.detail.progress))
                    );
                } catch (error) {
                    console.error('Gagal mengompres foto profil.', error);
                    this.isUploading = false;
                    this.uploadProgress = 0;
                    this.uploadError = error.message || 'Foto gagal dikompres. Silakan coba lagi.';
                }
            },
            async clearSelectedPhoto() {
                if (this.isUploading || this.isSaving || this.isClearing) return;

                this.isClearing = true;

                try {
                    await $wire.call('clearSelectedPhoto');
                } catch (error) {
                    console.error('Gagal menghapus pilihan foto profil.', error);
                    this.uploadError = 'Pilihan foto gagal dihapus. Silakan coba lagi.';
                } finally {
                    this.isClearing = false;
                }
            }
        }"
        x-on:profile-photo-updated.window="if (localPhotoPreview) URL.revokeObjectURL(localPhotoPreview); localPhotoPreview = null; selectedPhoto = null; originalSizeLabel = ''; compressedSizeLabel = ''; $refs.profilePhotoInput.value = ''"
        x-on:profile-photo-cleared.window="if (localPhotoPreview) URL.revokeObjectURL(localPhotoPreview); localPhotoPreview = null; selectedPhoto = null; originalSizeLabel = ''; compressedSizeLabel = ''; $refs.profilePhotoInput.value = ''"
    >
        <div class="grid w-full max-w-sm grid-cols-2 gap-3">
            <div class="space-y-1.5">
                <p class="text-xs font-medium text-gray-700 dark:text-gray-300">Foto saat ini</p>
                <div class="flex h-28 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-gray-100 text-3xl font-semibold uppercase text-gray-500 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">
                    @if (Auth::user()->profile_photo_url)
                        <img
                            src="{{ Auth::user()->profile_photo_url }}"
                            alt="Foto profil saat ini"
                            class="h-full w-full object-cover"
                        >
                    @else
                        {{ substr(Auth::user()->name, 0, 1) }}
                    @endif
                </div>
            </div>
            <div class="space-y-1.5">
                <p class="text-xs font-medium text-gray-700 dark:text-gray-300">Foto pilihan</p>
                <div class="flex h-28 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-gray-100 text-sm text-gray-500 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">
                    <img
                        x-show="localPhotoPreview"
                        x-bind:src="localPhotoPreview"
                        alt="Preview foto profil yang dipilih"
                        class="h-full w-full object-cover"
                    >
                    <span x-show="!localPhotoPreview">Belum dipilih</span>
                </div>
            </div>
        </div>

        <div class="space-y-2">
            <label for="profile-photo" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                Foto Profil
            </label>
            <div class="group relative overflow-hidden rounded-xl border-2 border-dashed border-emerald-300 bg-gradient-to-br from-emerald-50 via-white to-teal-50 transition duration-200 hover:border-emerald-500 hover:shadow-lg hover:shadow-emerald-900/10 dark:border-emerald-800 dark:from-gray-800 dark:via-gray-800 dark:to-emerald-950/40 dark:hover:border-emerald-500">
                <input
                    wire:key="profile-photo-input-{{ $photoInputKey }}"
                    x-ref="profilePhotoInput"
                    id="profile-photo"
                    name="photo"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    aria-describedby="profile-photo-help"
                    x-bind:disabled="isUploading || isSaving || isClearing"
                    x-on:change="
                        const file = $event.target.files[0];
                        if (!file) return;
                        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                            $event.target.value = '';
                            uploadError = 'File harus berupa gambar JPG, PNG, atau WebP.';
                            return;
                        }
                        if (file.size > 5 * 1024 * 1024) {
                            $event.target.value = '';
                            uploadError = 'Ukuran foto tidak boleh lebih dari 5 MB.';
                            return;
                        }
                        if (localPhotoPreview) URL.revokeObjectURL(localPhotoPreview);
                        selectedPhoto = file;
                        originalSizeLabel = formatFileSize(file.size);
                        compressedSizeLabel = '';
                        localPhotoPreview = URL.createObjectURL(file);
                        uploadError = null;
                    "
                    class="peer absolute inset-0 z-10 h-full w-full cursor-pointer opacity-0"
                >
                <div class="pointer-events-none flex min-h-32 flex-col items-center justify-center px-4 py-5 text-center">
                    <span class="mb-2 flex h-11 w-11 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 shadow-sm transition group-hover:scale-110 group-hover:bg-emerald-600 group-hover:text-white dark:bg-emerald-900/70 dark:text-emerald-300">
                        <i class="fas fa-cloud-upload-alt text-lg" aria-hidden="true"></i>
                    </span>
                    <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                        <span x-show="!selectedPhoto">Pilih foto profil</span>
                        <span x-show="selectedPhoto" x-cloak x-text="selectedPhoto?.name"></span>
                    </span>
                    <span class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Klik untuk memilih atau mengganti foto
                    </span>
                    <span id="profile-photo-help" class="mt-2 rounded-full bg-white/80 px-2.5 py-1 text-[11px] font-medium text-gray-500 shadow-sm dark:bg-gray-900/60 dark:text-gray-400">
                        JPG, PNG, WebP <span class="mx-1 text-emerald-500">•</span> Maksimal 5 MB
                    </span>
                    <span x-show="selectedPhoto" class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                        Asli: <span x-text="originalSizeLabel"></span>
                        <template x-if="compressedSizeLabel">
                            <span> · Dikompres: <span x-text="compressedSizeLabel"></span></span>
                        </template>
                    </span>
                </div>
                <span class="pointer-events-none absolute inset-0 rounded-xl ring-0 ring-emerald-500/30 transition peer-focus-visible:ring-4"></span>
            </div>
            <x-input-error class="mt-2 dark:text-red-400" :messages="$errors->get('photo')" />

            <div class="flex items-center gap-3">
                <span x-show="isUploading && !isSaving" class="inline-flex items-center gap-2 text-xs font-medium text-emerald-600 dark:text-emerald-400" role="status" aria-live="polite">
                    <i class="fas fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Upload foto <span x-text="Math.max(1, Math.min(100, Math.round(uploadProgress)))"></span>%</span>
                </span>
                <span x-show="isSaving" class="inline-flex items-center gap-2 text-xs font-medium text-emerald-600 dark:text-emerald-400" role="status" aria-live="polite">
                    <i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Menyimpan foto...
                </span>
                <x-action-message class="dark:text-emerald-400" on="profile-photo-updated">
                    Foto profil berhasil diperbarui.
                </x-action-message>
            </div>
            <div x-show="isUploading && !isSaving" x-cloak class="mt-2 h-1.5 w-full rounded-full bg-gray-200 dark:bg-gray-700">
                <div
                    class="h-1.5 rounded-full bg-emerald-500 transition-all duration-75"
                    :style="'width:' + Math.max(1, Math.min(100, Math.round(uploadProgress))) + '%'"
                ></div>
            </div>
            <p x-show="uploadError" x-text="uploadError" class="text-xs text-red-600 dark:text-red-400" role="alert"></p>
            <div x-show="localPhotoPreview" x-cloak class="flex items-center gap-3">
                <button
                    type="button"
                    x-on:click="clearSelectedPhoto()"
                    :disabled="isUploading || isSaving || isClearing"
                    class="inline-flex items-center gap-2 rounded-md bg-red-600 px-3 py-2 text-xs font-bold text-white shadow transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-70"
                >
                    <span x-show="!isClearing">
                        <i class="fas fa-trash mr-1" aria-hidden="true"></i> Hapus pilihan
                    </span>
                    <span x-show="isClearing" class="inline-flex items-center gap-2" role="status" aria-live="polite">
                        <i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Menghapus...
                    </span>
                </button>
            </div>
            <button
                type="button"
                x-on:click="uploadSelectedPhoto()"
                :disabled="isUploading || isSaving || isClearing || !selectedPhoto"
                class="inline-flex min-w-[120px] items-center justify-center gap-2 rounded-md bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-70"
            >
                <span x-show="!isSaving">
                    <i class="fas fa-cloud-upload-alt mr-1" aria-hidden="true"></i> Upload Foto
                </span>
                <span x-show="isSaving" class="inline-flex items-center gap-2" role="status" aria-live="polite">
                    <i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Menyimpan...
                </span>
            </button>
        </div>
    </div>

    <form wire:submit="updateProfileInformation" class="mt-6 space-y-6">
        <div>
            <x-input-label for="name" value="Nama" class="dark:text-gray-300" />
            <x-text-input wire:model="name" id="name" name="name" type="text" class="mt-1 block w-full dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 dark:focus:border-emerald-500 dark:focus:ring-emerald-500" required autofocus autocomplete="name" />
            <x-input-error class="mt-2 dark:text-red-400" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="Alamat Email" class="dark:text-gray-300" />
            <x-text-input wire:model="email" id="email" name="email" type="email" class="mt-1 block w-full dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 dark:focus:border-emerald-500 dark:focus:ring-emerald-500" required autocomplete="username" />
            <x-input-error class="mt-2 dark:text-red-400" :messages="$errors->get('email')" />

            @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800 dark:text-gray-200">
                        Alamat email Anda belum diverifikasi.

                        <button wire:click.prevent="sendVerification" class="underline text-sm text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-800">
                            Klik di sini untuk mengirim ulang email verifikasi.
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600 dark:text-green-400">
                            Tautan verifikasi baru telah dikirim ke alamat email Anda.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="updateProfileInformation"
                class="inline-flex items-center justify-center gap-2 px-4 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-md shadow transition disabled:opacity-70 disabled:cursor-not-allowed min-w-[120px]"
            >
                <span wire:loading.remove wire:target="updateProfileInformation">
                    <i class="fas fa-save mr-1"></i> Simpan
                </span>
                <span wire:loading wire:target="updateProfileInformation" class="inline-flex items-center justify-center gap-2" role="status" aria-live="polite">
                    <i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Menyimpan...
                </span>
            </button>

            <x-action-message class="me-3 dark:text-emerald-400" on="profile-updated">
                Perubahan berhasil disimpan.
            </x-action-message>
        </div>
    </form>
</section>
