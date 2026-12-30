<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\UserIndex;
use App\Models\Pasar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserIndexTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected Pasar $pasarA;

    protected Pasar $pasarB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pasarA = Pasar::create([
            'nama_pasar' => 'Pasar A',
            'kecamatan' => 'Kecamatan A',
            'kelurahan' => 'Kelurahan A',
        ]);
        $this->pasarB = Pasar::create([
            'nama_pasar' => 'Pasar B',
            'kecamatan' => 'Kecamatan B',
            'kelurahan' => 'Kelurahan B',
        ]);

        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'operator', 'guard_name' => 'web']);

        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole($adminRole);

        foreach (range(1, 12) as $number) {
            $user = User::factory()->create([
                'name' => sprintf('Pengguna %02d', $number),
                'email' => sprintf('pengguna%02d@example.test', $number),
                'pasar_id' => $this->pasarA->id,
            ]);
            $user->assignRole('operator');
        }

        $this->createOperator('Petugas Pasar B', 'pasar-b@example.test', $this->pasarB);
    }

    public function test_user_list_loads_more_and_filters_by_search_and_market(): void
    {
        $component = Livewire::actingAs($this->adminUser)
            ->test(UserIndex::class)
            ->assertSee('Pengguna 12')
            ->assertDontSee('Pengguna 02')
            ->assertSee('Muat lebih banyak')
            ->call('loadMore')
            ->assertSee('Pengguna 02')
            ->assertDontSee('Muat lebih banyak');

        $component->set('pasarFilter', (string) $this->pasarB->id)
            ->assertSee('Petugas Pasar B')
            ->assertDontSee('Pengguna 12');

        $component->set('search', 'pengguna12@example.test')
            ->assertSee('Tidak ada pengguna yang cocok');

        $component->set('pasarFilter', '')
            ->assertSee('Pengguna 12')
            ->assertDontSee('Pengguna 11');
    }

    public function test_user_list_limit_selector_uses_selected_batch_size(): void
    {
        Livewire::actingAs($this->adminUser)
            ->test(UserIndex::class)
            ->set('perPage', '20')
            ->assertSet('limit', 20)
            ->assertSee('Pengguna 01')
            ->assertSee('Petugas Pasar B')
            ->assertDontSee('Muat lebih banyak');
    }

    private function createOperator(string $name, string $email, Pasar $pasar): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'email' => $email,
            'pasar_id' => $pasar->id,
        ]);
        $user->assignRole('operator');

        return $user;
    }
}
