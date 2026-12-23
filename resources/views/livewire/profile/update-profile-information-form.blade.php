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
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'photo.required' => 'Pilih foto profil terlebih dahulu.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto tidak boleh lebih dari 2 MB.',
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
        <h2 class="text-lg font-medium text-gray-900">
            Informasi Profil
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            Perbarui foto, nama, dan alamat email akun Anda.
        </p>
    </header>

    <div class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-center">
        <div class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-full bg-gray-100 text-3xl font-semibold uppercase text-gray-500 dark:bg-gray-700 dark:text-gray-300">
            @if ($photo)
                <img src="{{ $photo->temporaryUrl() }}" alt="Preview foto profil" class="h-full w-full object-cover">
            @elseif (Auth::user()->profile_photo_url)
                <img src="{{ Auth::user()->profile_photo_url }}" alt="Foto profil {{ Auth::user()->name }}" class="h-full w-full object-cover">
            @else
                {{ substr(Auth::user()->name, 0, 1) }}
            @endif
        </div>

        <div class="space-y-2">
            <label for="profile-photo" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                Foto Profil
            </label>
            <input
                wire:model="photo"
                wire:key="profile-photo-input-{{ $photoInputKey }}"
                id="profile-photo"
                name="photo"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-1.5 text-sm text-gray-700 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500 file:mr-3 file:cursor-pointer file:rounded-md file:border file:border-emerald-200 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-emerald-700 hover:file:bg-emerald-100 dark:border-gray-600 dark:bg-gray-700/50 dark:text-gray-300 dark:file:border-emerald-800 dark:file:bg-emerald-900/40 dark:file:text-emerald-300"
            >
            <p class="text-xs text-gray-500 dark:text-gray-400">JPG, PNG, atau WebP. Maksimal 2 MB.</p>
            <x-input-error class="mt-2" :messages="$errors->get('photo')" />

            <div class="flex items-center gap-3">
                <span wire:loading wire:target="photo" class="inline-flex items-center gap-2 text-xs font-medium text-emerald-600 dark:text-emerald-400" role="status" aria-live="polite">
                    <i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Mengunggah & menyimpan foto...
                </span>
                <x-action-message on="profile-photo-updated">
                    Foto profil berhasil diperbarui.
                </x-action-message>
            </div>
            <button
                type="button"
                wire:click="updateProfilePhoto"
                wire:loading.attr="disabled"
                wire:target="updateProfilePhoto"
                class="inline-flex items-center gap-2 rounded-md bg-emerald-600 px-3 py-2 text-xs font-bold text-white shadow transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-70"
            >
                <span wire:loading.remove wire:target="updateProfilePhoto">Simpan Foto</span>
                <span wire:loading wire:target="updateProfilePhoto" role="status" aria-live="polite">
                    <i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Menyimpan foto...
                </span>
            </button>
        </div>
    </div>

    <form wire:submit="updateProfileInformation" class="mt-6 space-y-6">
        <div>
            <x-input-label for="name" value="Nama" />
            <x-text-input wire:model="name" id="name" name="name" type="text" class="mt-1 block w-full" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input wire:model="email" id="email" name="email" type="email" class="mt-1 block w-full" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800">
                        Alamat email Anda belum diverifikasi.

                        <button wire:click.prevent="sendVerification" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            Klik di sini untuk mengirim ulang email verifikasi.
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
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

            <x-action-message class="me-3" on="profile-updated">
                Perubahan berhasil disimpan.
            </x-action-message>
        </div>
    </form>
</section>
