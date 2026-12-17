<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\SaranaPrasarana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SaranaPrasaranaTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::findOrCreate('create', 'web'));
        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole($role);
    }

    public function test_create_validation_errors_are_reported_in_indonesian(): void
    {
        $component = Livewire::actingAs($this->adminUser)
            ->test(SaranaPrasarana::class)
            ->call('store')
            ->assertHasErrors(['nama_pasar', 'kecamatan', 'kelurahan']);

        $this->assertSame('Nama pasar wajib diisi.', $component->instance()->getErrorBag()->first('nama_pasar'));
        $this->assertSame('Kecamatan wajib diisi.', $component->instance()->getErrorBag()->first('kecamatan'));
        $this->assertSame('Kelurahan wajib diisi.', $component->instance()->getErrorBag()->first('kelurahan'));
    }

    public function test_temporary_market_image_upload_errors_are_reported_in_indonesian(): void
    {
        $component = Livewire::actingAs($this->adminUser)
            ->test(SaranaPrasarana::class)
            ->call('_uploadErrored', 'image', null, false)
            ->assertHasErrors('image');

        $this->assertSame(
            'Gagal mengunggah foto pasar. Pastikan formatnya JPG, JPEG, PNG, atau WEBP dan ukuran file maksimal 5 MB.',
            $component->instance()->getErrorBag()->first('image')
        );
    }
}
