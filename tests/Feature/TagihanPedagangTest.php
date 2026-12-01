<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\TagihanPedagangIndex;
use App\Models\Pasar;
use App\Models\Pedagang;
use App\Models\TagihanPedagang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TagihanPedagangTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected Pasar $pasar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pasar = Pasar::create([
            'nama_pasar' => 'Pasar Masomba',
            'kecamatan'  => 'Palu Selatan',
            'kelurahan'  => 'Tatura Utara',
        ]);

        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole($adminRole);
    }

    public function test_authenticated_user_can_access_tagihan_pedagang_page(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('dashboard.tagihan-pedagang'));
        $response->assertOk();
        $response->assertSee('Tagihan & Status Pembayaran Retribusi', false);
    }

    public function test_can_generate_tagihan_bulanan_without_duplicates(): void
    {
        $pedagang = Pedagang::create([
            'nama' => 'Budi Santoso',
            'jenis_sarana' => 'Kios',
            'jenis_usaha' => 'Sembako',
            'tarif_bulanan' => 150000,
            'pasar_id' => $this->pasar->id,
        ]);

        Livewire::actingAs($this->adminUser)
            ->test(TagihanPedagangIndex::class)
            ->call('generateTagihanBulanan')
            ->assertDispatched('notify');

        $this->assertDatabaseHas('tagihan_pedagangs', [
            'pedagang_id' => $pedagang->id,
            'pasar_id' => $this->pasar->id,
            'nominal_tagihan' => 150000,
            'nominal_dibayar' => 0,
            'status' => 'belum_bayar',
        ]);

        // Generate ulang tidak boleh duplikat
        Livewire::actingAs($this->adminUser)
            ->test(TagihanPedagangIndex::class)
            ->call('generateTagihanBulanan');

        $this->assertEquals(1, TagihanPedagang::where('pedagang_id', $pedagang->id)->count());
    }

    public function test_can_record_partial_and_full_payment(): void
    {
        $pedagang = Pedagang::create([
            'nama' => 'Siti Aminah',
            'jenis_sarana' => 'Los',
            'jenis_usaha' => 'Sayur',
            'tarif_bulanan' => 100000,
            'pasar_id' => $this->pasar->id,
        ]);

        $tagihan = TagihanPedagang::create([
            'pedagang_id' => $pedagang->id,
            'pasar_id' => $this->pasar->id,
            'tahun' => (int) date('Y'),
            'bulan' => (int) date('n'),
            'nominal_tagihan' => 100000,
            'nominal_dibayar' => 0,
            'status' => 'belum_bayar',
        ]);

        // Bayar sebagian
        Livewire::actingAs($this->adminUser)
            ->test(TagihanPedagangIndex::class)
            ->set('tagihanId', $tagihan->id)
            ->set('nominal_tagihan', 100000)
            ->set('nominal_dibayar', 50000)
            ->set('metode_pembayaran', 'Tunai')
            ->call('savePembayaran')
            ->assertDispatched('pembayaran-saved');

        $this->assertDatabaseHas('tagihan_pedagangs', [
            'id' => $tagihan->id,
            'nominal_dibayar' => 50000,
            'status' => 'sebagian',
        ]);

        // Tandai lunas cepat
        Livewire::actingAs($this->adminUser)
            ->test(TagihanPedagangIndex::class)
            ->call('tandaiLunas', $tagihan->id);

        $this->assertDatabaseHas('tagihan_pedagangs', [
            'id' => $tagihan->id,
            'nominal_dibayar' => 100000,
            'status' => 'lunas',
        ]);
    }
}
