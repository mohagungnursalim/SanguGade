<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component
{
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ], [
                'current_password.required' => 'Kata sandi saat ini wajib diisi.',
                'current_password.string' => 'Kata sandi saat ini harus berupa teks.',
                'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
                'password.required' => 'Kata sandi baru wajib diisi.',
                'password.string' => 'Kata sandi baru harus berupa teks.',
                'password.min' => 'Kata sandi baru minimal harus terdiri dari 8 karakter.',
                'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
                'password.letters' => 'Kata sandi baru harus mengandung setidaknya satu huruf.',
                'password.mixed' => 'Kata sandi baru harus mengandung huruf besar dan huruf kecil.',
                'password.numbers' => 'Kata sandi baru harus mengandung setidaknya satu angka.',
                'password.symbols' => 'Kata sandi baru harus mengandung setidaknya satu simbol.',
                'password.uncompromised' => 'Kata sandi baru pernah ditemukan dalam kebocoran data. Silakan gunakan kata sandi lain.',
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
    }
}; ?>

<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-white">
            Ubah Kata Sandi
        </h2>

        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            Gunakan kata sandi yang kuat untuk menjaga keamanan akun Anda.
        </p>
    </header>

    <form wire:submit="updatePassword" class="mt-6 space-y-6">
        <div x-data="{ showPassword: false }">
            <x-input-label for="update_password_current_password" value="Kata Sandi Saat Ini" class="dark:text-gray-300" />
            <div class="relative mt-1">
                <x-text-input wire:model="current_password" id="update_password_current_password" name="current_password" type="password" x-bind:type="showPassword ? 'text' : 'password'" class="block w-full pr-10 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 dark:focus:border-emerald-500 dark:focus:ring-emerald-500" autocomplete="current-password" />
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    :aria-pressed="showPassword"
                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600 dark:text-gray-400 dark:hover:text-gray-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:focus:ring-emerald-500"
                >
                    <i class="fas fa-eye-slash text-xs" x-show="showPassword" x-cloak></i>
                    <i class="fas fa-eye text-xs" x-show="!showPassword"></i>
                </button>
            </div>
            <x-input-error :messages="$errors->get('current_password')" class="mt-2 dark:text-red-400" />
        </div>

        <div x-data="{ showPassword: false }">
            <x-input-label for="update_password_password" value="Kata Sandi Baru" class="dark:text-gray-300" />
            <div class="relative mt-1">
                <x-text-input wire:model="password" id="update_password_password" name="password" type="password" x-bind:type="showPassword ? 'text' : 'password'" class="block w-full pr-10 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 dark:focus:border-emerald-500 dark:focus:ring-emerald-500" autocomplete="new-password" />
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    :aria-pressed="showPassword"
                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600 dark:text-gray-400 dark:hover:text-gray-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:focus:ring-emerald-500"
                >
                    <i class="fas fa-eye-slash text-xs" x-show="showPassword" x-cloak></i>
                    <i class="fas fa-eye text-xs" x-show="!showPassword"></i>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2 dark:text-red-400" />
        </div>

        <div x-data="{ showPassword: false }">
            <x-input-label for="update_password_password_confirmation" value="Konfirmasi Kata Sandi Baru" class="dark:text-gray-300" />
            <div class="relative mt-1">
                <x-text-input wire:model="password_confirmation" id="update_password_password_confirmation" name="password_confirmation" type="password" x-bind:type="showPassword ? 'text' : 'password'" class="block w-full pr-10 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 dark:focus:border-emerald-500 dark:focus:ring-emerald-500" autocomplete="new-password" />
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    :aria-pressed="showPassword"
                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600 dark:text-gray-400 dark:hover:text-gray-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:focus:ring-emerald-500"
                >
                    <i class="fas fa-eye-slash text-xs" x-show="showPassword" x-cloak></i>
                    <i class="fas fa-eye text-xs" x-show="!showPassword"></i>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2 dark:text-red-400" />
        </div>

        <div class="flex items-center gap-4">
            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="updatePassword"
                class="inline-flex items-center justify-center gap-2 px-4 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-md shadow transition disabled:opacity-70 disabled:cursor-not-allowed min-w-[120px]"
            >
                <span wire:loading.remove wire:target="updatePassword">
                    <i class="fas fa-save mr-1"></i> Simpan
                </span>
                <span wire:loading wire:target="updatePassword" class="inline-flex items-center justify-center gap-2" role="status" aria-live="polite">
                    <i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Menyimpan...
                </span>
            </button>

            <x-action-message class="me-3 dark:text-emerald-400" on="password-updated">
                Kata sandi berhasil diperbarui.
            </x-action-message>
        </div>
    </form>
</section>
