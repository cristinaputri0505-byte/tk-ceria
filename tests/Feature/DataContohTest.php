<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Siswa;
use App\Models\User;
use App\Support\DataContoh;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Tombol "Isi data contoh" di Cek Sistem: hanya menambah data, sekali saja, dan semua halaman tetap berjalan. */
class DataContohTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): User { return User::where('role', 'admin')->firstOrFail(); }

    public function test_admin_mengisi_data_contoh_tanpa_mengubah_data_lama(): void
    {
        $siswaLama = Siswa::orderBy('id')->get()->toArray();
        $absenLama = Absensi::count();

        $this->actingAs($this->admin())->get(route('admin.cek-sistem'))->assertOk()->assertSee('Isi data contoh sekarang');

        $r = $this->actingAs($this->admin())->post(route('admin.cek-sistem.data-contoh'));
        $r->assertRedirect(route('admin.cek-sistem'))->assertSessionHas('success')->assertSessionHas('kata_sandi_contoh');
        $kataSandi = session('kata_sandi_contoh');
        $this->followRedirects($r)->assertSee('@' . DataContoh::DOMAIN_ORTU)->assertDontSee('{{', false);

        // Data lama utuh
        $this->assertSame($siswaLama, Siswa::whereIn('id', array_column($siswaLama, 'id'))->orderBy('id')->get()->toArray());
        $this->assertSame($absenLama, Absensi::whereIn('siswa_id', array_column($siswaLama, 'id'))->count());

        // Data baru lengkap
        $this->assertSame(48, Siswa::count() - count($siswaLama));
        $this->assertTrue(DataContoh::sudahDiisi());
        $this->assertSame(0, Siswa::whereNull('orang_tua_id')->where('nis', '>', '2020000')->whereNotIn('id', array_column($siswaLama, 'id'))->count());
        $this->assertTrue(User::where('email', DataContoh::PENANDA)->firstOrFail()->kelasDiampu()->exists());

        // Nomor telepon karangan (0812-0000-xxxx), bukan nomor sungguhan
        $this->assertSame(0, Siswa::whereNotIn('id', array_column($siswaLama, 'id'))->where('telepon_ibu', 'not like', '08120000%')->count());

        // Halaman menampilkan kata sandi sekali, lalu status "sudah terisi"
        $this->actingAs($this->admin())->get(route('admin.cek-sistem'))->assertSee('Data contoh sudah terisi')->assertDontSee('Isi data contoh sekarang');

        // Klik kedua tidak menambah apa pun
        $jumlah = Siswa::count();
        $this->actingAs($this->admin())->post(route('admin.cek-sistem.data-contoh'))->assertSessionHas('error');
        $this->assertSame($jumlah, Siswa::count());

        // Akun contoh bisa login dengan kata sandi yang ditampilkan
        auth()->logout();
        $this->post(route('login.attempt'), ['email' => DataContoh::PENANDA, 'password' => $kataSandi])->assertRedirect(route('guru.dashboard'));
    }

    public function test_hanya_admin_yang_bisa_mengisi_data_contoh(): void
    {
        foreach (['guru', 'orangtua'] as $peran) {
            $this->actingAs(User::where('role', $peran)->first())->post(route('admin.cek-sistem.data-contoh'))->assertForbidden();
        }
        auth()->logout();
        $this->post(route('admin.cek-sistem.data-contoh'))->assertRedirect(route('login'));
        $this->assertFalse(DataContoh::sudahDiisi());
    }

    public function test_semua_halaman_berjalan_dengan_data_contoh(): void
    {
        DataContoh::isi($this->admin());
        $akun = [
            $this->admin(),
            User::where('email', DataContoh::PENANDA)->first(),
            User::where('email', 'like', '%@' . DataContoh::DOMAIN_ORTU)->orderBy('id')->first(),
        ];
        $siswa = Siswa::where('orang_tua_id', $akun[2]->id)->first();
        foreach ($akun as $u) {
            foreach (Route::getRoutes() as $route) {
                if (! in_array('GET', $route->methods()) || str_contains($route->uri(), '{') || str_starts_with($route->uri(), '_')) continue;
                $this->actingAs($u);
                $status = $this->get('/' . ltrim($route->uri(), '/'))->status();
                $this->assertLessThan(500, $status, "{$u->role} /{$route->uri()}");
            }
        }
        $this->actingAs($akun[2])->get(route('orangtua.anak', $siswa))->assertOk()->assertSee($siswa->nama);
        $this->actingAs($akun[2])->get(route('belajar.main', $siswa))->assertOk();
        $this->actingAs($akun[1])->get(route('guru.rekap.index', ['mode' => 'bulanan']))->assertOk()->assertSee('Mawar');
        $this->actingAs($akun[0])->get(route('admin.rekap-guru.index'))->assertOk()->assertSee('Nurul Hidayah');
    }
}
