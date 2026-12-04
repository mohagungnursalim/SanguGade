<?php

namespace App\Livewire\Dashboard;

use App\Models\Announcement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class AnnouncementPopup extends Component
{
    public ?array $currentAnnouncement = null;

    public function mount(): void
    {
        $this->checkForAnnouncement();
    }

    public function checkForAnnouncement(): void
    {
        $user = Auth::user();

        if (! $user || $this->currentAnnouncement !== null) {
            return;
        }

        $announcement = Announcement::query()
            ->where(function (Builder $query) use ($user) {
                $query->where('send_to_all', true)
                    ->orWhereHas('recipients', fn (Builder $recipients) => $recipients->where('users.id', $user->id));
            })
            ->whereDoesntHave('views', fn ($query) => $query->where('user_id', $user->id))
            ->oldest()
            ->first();

        if (! $announcement) {
            return;
        }

        $viewCreated = DB::table('announcement_views')->insertOrIgnore([
            'announcement_id' => $announcement->id,
            'user_id' => $user->id,
            'viewed_at' => now(),
        ]);

        if ($viewCreated === 0) {
            return;
        }

        $this->currentAnnouncement = [
            'message' => $announcement->message,
            'image' => $announcement->image_path ? asset('storage/'.$announcement->image_path) : null,
            'audio' => $announcement->audio_path ? asset('storage/'.$announcement->audio_path) : null,
        ];

        if ($this->currentAnnouncement['audio']) {
            $this->dispatch('announcement-audio-play', url: $this->currentAnnouncement['audio']);
        }
    }

    public function dismiss(): void
    {
        $this->currentAnnouncement = null;
        $this->dispatch('announcement-audio-stop');
    }

    public function render()
    {
        return view('livewire.dashboard.announcement-popup');
    }
}
