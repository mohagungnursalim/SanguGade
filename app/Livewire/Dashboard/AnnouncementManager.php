<?php

namespace App\Livewire\Dashboard;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class AnnouncementManager extends Component
{
    use WithFileUploads;

    public string $message = '';

    public $image;

    public $audio;

    public bool $sendToAll = true;

    public array $selectedUsers = [];

    public function publish(): void
    {
        abort_unless(Auth::user()?->hasRole('admin'), 403);

        $validated = $this->validate([
            'message' => 'nullable|string|max:500',
            'image' => 'nullable|image|max:5120',
            'audio' => 'nullable|mimes:mp3,wav,ogg,m4a|max:10240',
            'sendToAll' => 'required|boolean',
            'selectedUsers' => 'array',
            'selectedUsers.*' => 'required|integer|distinct|exists:users,id',
        ], [
            'image.image' => 'File informasi harus berupa gambar.',
            'image.max' => 'Ukuran gambar maksimal 5 MB.',
            'audio.mimes' => 'Audio harus berformat MP3, WAV, OGG, atau M4A.',
            'audio.max' => 'Ukuran audio maksimal 10 MB.',
            'selectedUsers.required' => 'Pilih setidaknya satu penerima.',
            'selectedUsers.*.exists' => 'Salah satu penerima yang dipilih tidak valid.',
        ]);

        if (blank($validated['message']) && ! $this->image && ! $this->audio) {
            $this->addError('message', 'Isi pesan, unggah gambar, atau unggah audio sebelum mengirim.');

            return;
        }

        if (! $this->sendToAll && empty($this->selectedUsers)) {
            $this->addError('selectedUsers', 'Pilih setidaknya satu penerima atau kirim ke semua pengguna.');

            return;
        }

        $announcement = Announcement::create([
            'user_id' => Auth::id(),
            'message' => filled($validated['message']) ? trim($validated['message']) : null,
            'image_path' => $this->image?->store('announcements', 'public'),
            'audio_path' => $this->audio?->store('announcements', 'public'),
            'send_to_all' => $this->sendToAll,
        ]);
        $sentToAll = $this->sendToAll;

        if (! $sentToAll) {
            $announcement->recipients()->sync($this->selectedUsers);
        }

        $this->reset(['message', 'image', 'audio', 'selectedUsers']);
        $this->sendToAll = true;
        $this->dispatch(
            'notify',
            type: 'success',
            message: $sentToAll
                ? 'Informasi berhasil dikirim ke semua pengguna!'
                : 'Informasi berhasil dikirim ke pengguna yang dipilih!'
        );
    }

    public function deleteAnnouncement(int $announcementId): void
    {
        abort_unless(Auth::user()?->hasRole('admin'), 403);

        $announcement = Announcement::findOrFail($announcementId);
        $mediaPaths = array_filter([$announcement->image_path, $announcement->audio_path]);

        $announcement->delete();

        foreach ($mediaPaths as $path) {
            Storage::disk('public')->delete($path);
        }

        $this->dispatch('notify', type: 'success', message: 'Riwayat informasi berhasil dihapus.');
    }

    public function render()
    {
        abort_unless(Auth::user()?->hasRole('admin'), 403);

        return view('livewire.dashboard.announcements', [
            'announcements' => Announcement::with(['sender', 'recipients:id,name'])->latest()->limit(10)->get(),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
        ])->layout('layouts.dashboard.main');
    }
}
