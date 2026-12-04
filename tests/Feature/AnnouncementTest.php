<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\AnnouncementManager;
use App\Livewire\Dashboard\AnnouncementPopup;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_send_an_announcement_to_all_users(): void
    {
        $admin = $this->createAdmin();
        $recipient = User::factory()->create();

        Livewire::actingAs($admin)
            ->test(AnnouncementManager::class)
            ->set('message', 'Tetap semangat! 😂')
            ->call('publish')
            ->assertHasNoErrors()
            ->assertDispatched('announcement-form-reset')
            ->assertSet('audio', null)
            ->assertSet('image', null);

        $this->assertDatabaseHas('announcements', [
            'user_id' => $admin->id,
            'message' => 'Tetap semangat! 😂',
        ]);

        Livewire::actingAs($recipient)
            ->test(AnnouncementPopup::class)
            ->assertSee('Tetap semangat! 😂');

        $this->assertDatabaseHas('announcement_views', [
            'user_id' => $recipient->id,
        ]);
    }

    public function test_admin_can_send_an_announcement_to_selected_users_only(): void
    {
        $admin = $this->createAdmin();
        $recipient = User::factory()->create();
        $otherUser = User::factory()->create();

        Livewire::actingAs($admin)
            ->test(AnnouncementManager::class)
            ->set('message', 'Khusus untuk pengguna terpilih')
            ->set('sendToAll', false)
            ->set('selectedUsers', [(string) $recipient->id])
            ->call('publish')
            ->assertHasNoErrors();

        $announcement = Announcement::firstOrFail();
        $this->assertFalse($announcement->send_to_all);
        $this->assertDatabaseHas('announcement_recipients', [
            'announcement_id' => $announcement->id,
            'user_id' => $recipient->id,
        ]);

        Livewire::actingAs($recipient)
            ->test(AnnouncementPopup::class)
            ->assertSee('Khusus untuk pengguna terpilih');

        Livewire::actingAs($otherUser)
            ->test(AnnouncementPopup::class)
            ->assertDontSee('Khusus untuk pengguna terpilih');
    }

    public function test_selected_recipients_are_required_when_not_sending_to_everyone(): void
    {
        Livewire::actingAs($this->createAdmin())
            ->test(AnnouncementManager::class)
            ->set('message', 'Pengumuman tanpa penerima')
            ->set('sendToAll', false)
            ->call('publish')
            ->assertHasErrors('selectedUsers');

        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_announcement_audio_uses_global_player_and_stops_when_dismissed(): void
    {
        $recipient = User::factory()->create();
        Announcement::create([
            'message' => 'Ada audio',
            'audio_path' => 'announcements/laugh.mp3',
        ]);

        Livewire::actingAs($recipient)
            ->test(AnnouncementPopup::class)
            ->assertSee('Putar suara')
            ->assertDispatched('announcement-audio-play', url: asset('storage/announcements/laugh.mp3'))
            ->call('dismiss')
            ->assertDispatched('announcement-audio-stop');
    }

    public function test_announcement_popup_only_shows_an_announcement_once_per_user(): void
    {
        $admin = $this->createAdmin();
        $recipient = User::factory()->create();
        Announcement::create([
            'user_id' => $admin->id,
            'message' => 'Semangat!',
        ]);

        Livewire::actingAs($recipient)
            ->test(AnnouncementPopup::class)
            ->assertSee('Semangat!')
            ->call('dismiss')
            ->assertSet('currentAnnouncement', null)
            ->call('checkForAnnouncement')
            ->assertDontSee('Semangat!');
    }

    public function test_popup_is_rendered_in_the_dashboard_layout(): void
    {
        $admin = $this->createAdmin();
        $recipient = User::factory()->create();
        Announcement::create([
            'user_id' => $admin->id,
            'message' => 'Semangat di semua halaman!',
        ]);

        $this->actingAs($recipient)
            ->get(route('dashboard.profile'))
            ->assertOk()
            ->assertSee('Semangat di semua halaman!');
    }

    public function test_admins_and_opd_can_open_the_announcement_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard.announcements.index'))
            ->assertForbidden();

        $this->actingAs($this->createAdmin())
            ->get(route('dashboard.announcements.index'))
            ->assertOk()
            ->assertSee('Informasi & Pengumuman');

        Role::create(['name' => 'opd', 'guard_name' => 'web']);
        $opd = User::factory()->create();
        $opd->assignRole('opd');

        $this->actingAs($opd)
            ->get(route('dashboard.announcements.index'))
            ->assertOk()
            ->assertSee('Informasi & Pengumuman');
    }

    public function test_admin_must_provide_a_message_or_media(): void
    {
        Livewire::actingAs($this->createAdmin())
            ->test(AnnouncementManager::class)
            ->call('publish')
            ->assertHasErrors('message');

        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_admin_can_send_an_image_and_audio_without_a_caption(): void
    {
        Storage::fake('public');

        Livewire::actingAs($this->createAdmin())
            ->test(AnnouncementManager::class)
            ->set('image', UploadedFile::fake()->image('announcement.png'))
            ->set('audio', UploadedFile::fake()->create('laugh.mp3', 10, 'audio/mpeg'))
            ->call('publish')
            ->assertHasNoErrors();

        $announcement = Announcement::firstOrFail();

        $this->assertNull($announcement->message);
        Storage::disk('public')->assertExists($announcement->image_path);
        Storage::disk('public')->assertExists($announcement->audio_path);
    }

    public function test_admin_can_delete_an_announcement_and_its_media(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('announcements/image.png', 'image');
        Storage::disk('public')->put('announcements/audio.mp3', 'audio');

        $announcement = Announcement::create([
            'message' => 'Informasi yang sudah tidak berlaku',
            'image_path' => 'announcements/image.png',
            'audio_path' => 'announcements/audio.mp3',
        ]);
        $viewId = $announcement->views()->create([
            'user_id' => User::factory()->create()->id,
            'viewed_at' => now(),
        ])->id;

        Livewire::actingAs($this->createAdmin())
            ->test(AnnouncementManager::class)
            ->call('deleteAnnouncement', $announcement->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
        $this->assertDatabaseMissing('announcement_views', ['id' => $viewId]);
        Storage::disk('public')->assertMissing('announcements/image.png');
        Storage::disk('public')->assertMissing('announcements/audio.mp3');
    }

    public function test_non_admin_cannot_delete_an_announcement(): void
    {
        $announcement = Announcement::create(['message' => 'Informasi']);

        try {
            $this->actingAs(User::factory()->create());
            app(AnnouncementManager::class)->deleteAnnouncement($announcement->id);
            $this->fail('Non-admin users must not delete announcements.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertDatabaseHas('announcements', ['id' => $announcement->id]);
    }

    public function test_opd_can_publish_and_delete_announcements(): void
    {
        Role::create(['name' => 'opd', 'guard_name' => 'web']);
        $opd = User::factory()->create();
        $opd->assignRole('opd');

        Livewire::actingAs($opd)
            ->test(AnnouncementManager::class)
            ->set('message', 'Informasi dari OPD')
            ->call('publish')
            ->assertHasNoErrors();

        $announcement = Announcement::firstOrFail();
        $this->assertSame($opd->id, $announcement->user_id);

        Livewire::actingAs($opd)
            ->test(AnnouncementManager::class)
            ->call('deleteAnnouncement', $announcement->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
    }

    private function createAdmin(): User
    {
        $role = Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole($role);

        return $admin;
    }
}
