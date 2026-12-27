<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard/profile');

        $response
            ->assertOk()
            ->assertSeeVolt('profile.update-profile-information-form')
            ->assertSeeVolt('profile.update-password-form');
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $component = Volt::test('profile.update-profile-information-form')
            ->set('name', 'Test User')
            ->set('email', 'test@example.com')
            ->call('updateProfileInformation');

        $component
            ->assertHasNoErrors()
            ->assertNoRedirect();

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_profile_photo_can_be_uploaded_and_replaced(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user);

        $component = Volt::test('profile.update-profile-information-form')
            ->set('name', 'Updated Name')
            ->set('email', 'updated@example.com')
            ->call('updateProfileInformation')
            ->assertHasNoErrors()
            ->set('photo', UploadedFile::fake()->image('profile.jpg'))
            ->assertSee('Preview foto profil')
            ->assertSee('Foto saat ini')
            ->assertSee('Foto pilihan')
            ->assertSee('Belum dipilih')
            ->assertSee('Pilih foto profil')
            ->assertSee('Klik untuk memilih atau mengganti foto')
            ->assertSee('border-dashed')
            ->assertDontSee('wire:model="photo"')
            ->assertSee('uploadSelectedPhoto()')
            ->assertSee('bg-emerald-600')
            ->assertSee('Hapus pilihan')
            ->assertSee('wire:loading')
            ->assertSee('uploadProgress')
            ->assertSee('isSaving')
            ->assertSee('isClearing')
            ->assertSee('isUploading && !isSaving', false)
            ->assertDontSee('wire:target="updateProfilePhoto"')
            ->assertDontSee('wire:target="clearSelectedPhoto')
            ->assertSee('compressPhoto')
            ->assertSee('Maksimal 5 MB')
            ->assertDontSee('preview-file')
            ->assertSee('Upload Foto');

        $this->assertNull($user->fresh()->profile_photo_path);

        $component
            ->call('updateProfilePhoto')
            ->assertHasNoErrors()
            ->assertDispatched('profile-photo-updated')
            ->assertSet('name', 'Updated Name')
            ->assertSet('email', 'updated@example.com')
            ->assertSet('photo', null)
            ->assertSet('photoInputKey', 1);

        $firstPhotoPath = $user->refresh()->profile_photo_path;
        $this->assertNotNull($firstPhotoPath);
        Storage::disk('public')->assertExists($firstPhotoPath);

        $component
            ->set('photo', UploadedFile::fake()->image('new-profile.png'))
            ->call('updateProfilePhoto')
            ->assertHasNoErrors()
            ->assertDispatched('profile-photo-updated')
            ->assertSet('name', 'Updated Name')
            ->assertSet('email', 'updated@example.com')
            ->assertSet('photo', null)
            ->assertSet('photoInputKey', 2);

        $newPhotoPath = $user->refresh()->profile_photo_path;
        $this->assertNotSame($firstPhotoPath, $newPhotoPath);
        Storage::disk('public')->assertMissing($firstPhotoPath);
        Storage::disk('public')->assertExists($newPhotoPath);
        $this->assertStringContainsString($newPhotoPath, $user->profile_photo_url);
    }

    public function test_profile_photo_upload_rejects_files_over_five_megabytes(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Volt::test('profile.update-profile-information-form')
            ->set('photo', UploadedFile::fake()->image('large-profile.jpg')->size(5121))
            ->call('updateProfilePhoto')
            ->assertHasErrors(['photo' => 'max']);
    }

    public function test_profile_photo_is_rendered_in_the_navbar_and_user_list(): void
    {
        Storage::fake('public');
        $photoPath = UploadedFile::fake()->image('profile.jpg')->store('profile-photos', 'public');
        $user = User::factory()->create(['profile_photo_path' => $photoPath]);

        $photoUrl = '/storage/'.$photoPath;

        $this->withServerVariables([
            'HTTP_HOST' => '127.0.0.1:8000',
            'SERVER_PORT' => '8000',
        ])->actingAs($user)
            ->get('/dashboard/profile')
            ->assertOk()
            ->assertSee($photoUrl);

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'operator', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $user->assignRole('operator');

        $this->actingAs($admin)
            ->get(route('dashboard.users.index'))
            ->assertOk()
            ->assertSee($photoUrl);

        Storage::disk('public')->assertExists($photoPath);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $component = Volt::test('profile.update-profile-information-form')
            ->set('name', 'Test User')
            ->set('email', $user->email)
            ->call('updateProfileInformation');

        $component
            ->assertHasNoErrors()
            ->assertNoRedirect();

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $component = Volt::test('profile.delete-user-form')
            ->set('password', 'password')
            ->call('deleteUser');

        $component
            ->assertHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $component = Volt::test('profile.delete-user-form')
            ->set('password', 'wrong-password')
            ->call('deleteUser');

        $component
            ->assertHasErrors('password')
            ->assertNoRedirect();

        $this->assertNotNull($user->fresh());
    }
}
