<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Satu kelas bisa diampu wali kelas + guru pendamping. */
class GuruPendampingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function guruBaru(string $nama): User
    {
        return User::create(['name' => $nama, 'email' => strtolower($nama).'@contoh.test', 'password' => 'password123', 'role' => 'guru']);
    }

    public function test_guru_tanpa_kelas_belum_punya_akses_lalu_dapat_akses_sebagai_pendamping(): void
    {
        $admin = User::where('email', 'admin@tkceria.sch.id')->firstOrFail();
        $kelas = Kelas::whereNotNull('wali_guru_id')->firstOrFail();
        $pendamping = $this->guruBaru('Pendamping');

        $this->actingAs($pendamping)->get(route('guru.rekap.index'))->assertOk()->assertSee('Belum ada kelas');
        $this->assertFalse($kelas->dikelolaOleh($pendamping));

        $this->actingAs($admin)->put(route('admin.kelas.update', $kelas), [
            'nama' => $kelas->nama, 'kelompok' => $kelas->kelompok, 'tahun_ajaran' => $kelas->tahun_ajaran,
            'wali_guru_id' => $kelas->wali_guru_id, 'pendamping' => [$pendamping->id],
        ])->assertRedirect(route('admin.kelas.index'));

        $kelas->refresh();
        $this->assertTrue($kelas->dikelolaOleh($pendamping));
        $this->assertTrue($kelas->dikelolaOleh($kelas->wali));
        $this->actingAs($pendamping)->get(route('guru.rekap.index'))->assertOk()->assertSee($kelas->nama);
        $this->actingAs($admin)->get(route('admin.kelas.index'))->assertOk()->assertSee('Pendamping');
    }

    public function test_mengosongkan_pendamping_mencabut_akses_dan_wali_tetap(): void
    {
        $admin = User::where('email', 'admin@tkceria.sch.id')->firstOrFail();
        $kelas = Kelas::whereNotNull('wali_guru_id')->firstOrFail();
        $pendamping = $this->guruBaru('Pendamping');
        $kelas->setPendamping([$pendamping->id]);
        $this->assertTrue($kelas->dikelolaOleh($pendamping));

        $this->actingAs($admin)->put(route('admin.kelas.update', $kelas), [
            'nama' => $kelas->nama, 'kelompok' => $kelas->kelompok, 'tahun_ajaran' => $kelas->tahun_ajaran,
            'wali_guru_id' => $kelas->wali_guru_id,
        ])->assertRedirect();

        $kelas->refresh();
        $this->assertFalse($kelas->dikelolaOleh($pendamping));
        $this->assertTrue($kelas->wali->kelasDiampu()->whereKey($kelas->id)->exists());
    }
}
