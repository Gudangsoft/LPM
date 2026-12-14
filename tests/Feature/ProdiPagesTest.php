<?php

namespace Tests\Feature;

use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsAmiData;
use Tests\TestCase;

class ProdiPagesTest extends TestCase
{
    use RefreshDatabase, BuildsAmiData;

    public function test_semua_halaman_prodi_tampil(): void
    {
        $this->seedRoles();
        $prodi = Prodi::create(['kode' => 'TI', 'nama' => 'Teknik Informatika', 'jenjang' => 'D3', 'is_active' => true]);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.prodi.index'))
            ->assertOk()->assertSee('Teknik Informatika')->assertSee('Total Program Studi');
        $this->actingAs($admin)->get(route('admin.prodi.create'))->assertOk()->assertSee('Pratinjau');
        $this->actingAs($admin)->get(route('admin.prodi.edit', $prodi))->assertOk()->assertSee('Teknik Informatika');
        $this->actingAs($admin)->get(route('admin.prodi.show', $prodi))->assertOk()->assertSee('Riwayat Akreditasi');
    }

    public function test_jenjang_custom_tersimpan_dan_muncul_di_semua_pilihan(): void
    {
        $this->seedRoles();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.prodi.store'), [
            'kode' => 'PPG', 'nama' => 'Profesi Guru', 'jenjang' => '  Profesi ', 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('prodi', ['kode' => 'PPG', 'jenjang' => 'Profesi']);

        $this->assertContains('Profesi', Prodi::jenjangOptions());
        $this->actingAs($admin)->get(route('admin.prodi.index'))->assertOk()->assertSee('jj-custom', false);
        $this->actingAs($admin)->get(route('admin.prodi.create'))->assertSee('value="Profesi"', false);
        $this->actingAs($admin)->get(route('admin.ami.kerangka.create'))->assertOk()->assertSee('value="Profesi"', false);
    }

    public function test_pencarian_tidak_melewati_filter_jenjang(): void
    {
        $this->seedRoles();
        Prodi::create(['kode' => 'TI3', 'nama' => 'Informatika', 'jenjang' => 'D3', 'is_active' => true]);
        Prodi::create(['kode' => 'TI1', 'nama' => 'Informatika Sarjana', 'jenjang' => 'S1', 'is_active' => true]);

        $this->actingAs($this->admin())->get(route('admin.prodi.index', ['search' => 'Informatika', 'jenjang' => 'S1']))
            ->assertOk()->assertSee('Informatika Sarjana')->assertDontSee('TI3');
    }
}
