<?php

namespace App\Support;

use App\Http\Controllers\Guru\PerkembanganController;
use App\Models\Absensi;
use App\Models\ChatPesan;
use App\Models\ElearningTugas;
use App\Models\GuruKehadiran;
use App\Models\Kelas;
use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\Perkembangan;
use App\Models\Pesan;
use App\Models\Siswa;
use App\Models\Staff;
use App\Models\Tagihan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Data contoh yang terlihat seperti data sekolah sungguhan, untuk demo, presentasi, dan screenshot skripsi.
 *
 * - HANYA MENAMBAH data. Data yang sudah ada tidak diubah dan tidak dihapus.
 * - Semua nama, alamat, dan nomor telepon adalah karangan. Nomor telepon memakai pola 0812-0000-xxxx
 *   agar tombol WhatsApp tidak pernah mengarah ke nomor orang sungguhan.
 * - Hanya bisa diisi sekali (ditandai akun guru contoh pertama).
 * - Semua akun contoh memakai satu kata sandi acak yang ditampilkan sekali kepada admin.
 */
class DataContoh
{
    public const DOMAIN_GURU = 'tkalistiqomah.sch.id';
    public const DOMAIN_ORTU = 'ortu.tkalistiqomah.sch.id';
    public const PENANDA = 'nurul.hidayah@' . self::DOMAIN_GURU;

    private Randomizer $acak;
    private Carbon $sekarang;

    public static function sudahDiisi(): bool
    {
        return User::where('email', self::PENANDA)->exists();
    }

    /**
     * @return array{0: bool, 1: string, 2: ?string} [berhasil, pesan, kata sandi akun contoh]
     */
    public static function isi(User $admin): array
    {
        if (self::sudahDiisi()) {
            return [false, 'Data contoh sudah pernah diisi sebelumnya, jadi tidak ditambahkan lagi.', null];
        }

        $kataSandi = Str::password(10, symbols: false);
        $diri = new self();
        $jumlah = DB::transaction(fn () => $diri->jalankan($admin, $kataSandi));

        $ringkas = collect($jumlah)->filter()->map(fn ($n, $k) => "{$n} {$k}")->join(', ');

        return [true, 'Data contoh berhasil ditambahkan: ' . $ringkas . '.', $kataSandi];
    }

    private function jalankan(User $admin, string $kataSandi): array
    {
        $this->acak = new Randomizer(new Mt19937(20261127));
        $this->sekarang = now();
        $hash = Hash::make($kataSandi);   // satu hash untuk semua akun contoh (cepat)
        $jumlah = [];

        $tahun = $this->sekarang->month >= 7 ? $this->sekarang->year : $this->sekarang->year - 1;
        $ta = $tahun . '/' . ($tahun + 1);

        // ---------------- Guru ----------------
        $daftarGuru = [
            ['Nurul Hidayah, S.Pd.', 'nurul.hidayah', 'Wali Kelas A1', 'S1 PG-PAUD'],
            ['Siti Khadijah, S.Pd.AUD', 'siti.khadijah', 'Wali Kelas A2', 'S1 PG-PAUD'],
            ['Ratna Dewi Lestari, S.Pd.', 'ratna.dewi', 'Wali Kelas B1', 'S1 PG-PAUD'],
            ['Fitriani Rahmawati, S.Pd.', 'fitriani.r', 'Wali Kelas B2', 'S1 Pendidikan Guru PAUD'],
            ['Ahmad Fauzi, S.Pd.I', 'ahmad.fauzi', 'Guru Agama & Tahfiz', 'S1 Pendidikan Agama Islam'],
        ];
        $guru = [];
        foreach ($daftarGuru as $i => [$nama, $surel, $jabatan]) {
            $guru[] = User::create([
                'name' => $nama, 'email' => $surel . '@' . self::DOMAIN_GURU, 'password' => $hash, 'role' => User::GURU,
                'jabatan' => $jabatan, 'telepon' => $this->telepon(100 + $i),
            ]);
        }
        $jumlah['guru'] = count($guru);

        $urutanStaff = (int) Staff::max('urutan');
        foreach ($daftarGuru as [$nama, , $jabatan, $pendidikan]) {
            if (Staff::where('nama', $nama)->doesntExist()) {
                Staff::create(['nama' => $nama, 'jabatan' => $jabatan, 'pendidikan' => $pendidikan, 'urutan' => ++$urutanStaff]);
            }
        }

        // ---------------- Kelas ----------------
        $kelas = [];
        foreach ([['A1 Mawar', 'A'], ['A2 Melati', 'A'], ['B1 Anggrek', 'B'], ['B2 Kenanga', 'B']] as $i => [$nama, $kelompok]) {
            if (Kelas::where('nama', $nama)->where('tahun_ajaran', $ta)->exists()) $nama .= ' (contoh)';
            $kelas[] = Kelas::create(['nama' => $nama, 'kelompok' => $kelompok, 'tahun_ajaran' => $ta, 'wali_guru_id' => $guru[$i]->id]);
        }
        $jumlah['kelas'] = count($kelas);

        // ---------------- Siswa & orang tua ----------------
        $anak = [
            // A1 Mawar
            ['Aisyah Putri Ramadhani', 'P'], ['Muhammad Rafa Alfarizi', 'L'], ['Khanza Nur Aqila', 'P'], ['Arkan Maulana Yusuf', 'L'],
            ['Nadhira Zahra Kamila', 'P'], ['Fatih Al Ghifari', 'L'], ['Alesha Humaira', 'P'], ['Rayyan Adhitama', 'L'],
            ['Syifa Azzahra', 'P'], ['Abdullah Hanif Prasetyo', 'L'], ['Kirana Ayu Lestari', 'P'], ['Zidan Ar Rasyid', 'L'],
            // A2 Melati
            ['Hafizah Nur Annisa', 'P'], ['Muhammad Alif Firdaus', 'L'], ['Shakila Adzkia', 'P'], ['Azka Naufal Pratama', 'L'],
            ['Naura Salsabila', 'P'], ['Ibrahim Malik Hakim', 'L'], ['Qeisha Anindya', 'P'], ['Raihan Dzaky Ramadhan', 'L'],
            ['Adiba Khairunnisa', 'P'], ['Umar Fadhil Akbar', 'L'], ['Talita Zahira', 'P'], ['Gibran Satria Wibowo', 'L'],
            // B1 Anggrek
            ['Azzahra Nayla Putri', 'P'], ['Muhammad Faqih Hidayat', 'L'], ['Aqilah Shafira', 'P'], ['Daffa Rizky Saputra', 'L'],
            ['Alya Rahmania', 'P'], ['Yusuf Alfatih', 'L'], ['Nabila Husna', 'P'], ['Hamzah Arrayyan', 'L'],
            ['Zalfa Nadhifa', 'P'], ['Kenzie Arsyad Mahendra', 'L'], ['Hanum Az Zahra', 'P'], ['Rafif Ahmad Fauzan', 'L'],
            // B2 Kenanga
            ['Medina Aulia', 'P'], ['Muhammad Zaky Al Farabi', 'L'], ['Keysha Amira', 'P'], ['Bilal Abdurrahman', 'L'],
            ['Shofiyah Nur Hasanah', 'P'], ['Fathan Arya Nugraha', 'L'], ['Inara Mahira', 'P'], ['Ghazi Al Hafidz', 'L'],
            ['Ayesha Rania', 'P'], ['Rasya Danendra', 'L'], ['Zahira Ulya', 'P'], ['Athar Rizqullah', 'L'],
        ];
        $ayahDepan = ['Ahmad', 'Budi', 'Dedi', 'Hendra', 'Agus', 'Muhammad', 'Rizal', 'Andri', 'Fajar', 'Yudi', 'Arif', 'Bayu', 'Wahyu', 'Eko', 'Hadi', 'Rahmat', 'Sigit', 'Ilham', 'Fikri', 'Teguh', 'Ari', 'Doni'];
        $ayahBelakang = ['Setiawan', 'Kurniawan', 'Saputra', 'Hidayat', 'Firmansyah', 'Wijaya', 'Nugraha', 'Prasetyo', 'Santoso', 'Purnomo', 'Susanto', 'Pramono', 'Maulana', 'Ramadhan', 'Gunawan', 'Permana', 'Fauzi', 'Syahputra'];
        $ibuDepan = ['Siti', 'Nur', 'Dewi', 'Rina', 'Fitri', 'Lina', 'Wulan', 'Ayu', 'Indah', 'Maya', 'Rani', 'Yuni', 'Eka', 'Desi', 'Novi', 'Rahma', 'Annisa', 'Mega', 'Dian', 'Putri', 'Sri', 'Lia'];
        $ibuBelakang = ['Rahmawati', 'Handayani', 'Lestari', 'Wulandari', 'Kurniasih', 'Puspitasari', 'Marlina', 'Susanti', 'Fitriani', 'Anggraini', 'Safitri', 'Nurjanah', 'Hasanah', 'Oktaviani'];
        $kerjaAyah = ['Karyawan swasta', 'Wiraswasta', 'PNS', 'Guru', 'Pedagang', 'Pegawai BUMN', 'Montir', 'Perawat', 'Karyawan swasta', 'Wiraswasta', 'TNI', 'Pengemudi ojek daring'];
        $kerjaIbu = ['Ibu rumah tangga', 'Ibu rumah tangga', 'Guru', 'Karyawan swasta', 'Ibu rumah tangga', 'Bidan', 'Wiraswasta', 'PNS', 'Penjahit', 'Ibu rumah tangga'];
        $kota = ['Bogor', 'Jakarta', 'Depok', 'Bekasi', 'Tangerang', 'Bandung', 'Sukabumi', 'Cianjur', 'Bogor', 'Bogor'];
        $jalan = ['Jl. Masjid', 'Jl. Kenanga', 'Jl. Flamboyan', 'Jl. Melati Raya', 'Jl. Cempaka', 'Jl. Nusa Indah', 'Jl. Dahlia', 'Gg. Mushola', 'Jl. Pelita', 'Jl. Teratai'];
        $kesehatan = [3 => 'Alergi telur', 11 => 'Asma ringan, membawa inhaler', 20 => 'Alergi udang', 33 => 'Mudah mimisan saat kelelahan', 41 => 'Alergi susu sapi'];
        // Kakak-adik: anak di kelompok B (indeks kiri) bersaudara dengan anak di kelompok A (indeks kanan)
        $saudara = [26 => 2, 31 => 15, 38 => 8, 45 => 21];

        // NIS: tahun masuk + 3 digit; geser bila bentrok dengan NIS yang sudah ada
        $geser = 500;
        do {
            $nisList = array_map(fn ($i) => sprintf('%d%03d', $i < 24 ? $tahun : $tahun - 1, $geser + $i), array_keys($anak));
            $bentrok = Siswa::whereIn('nis', $nisList)->exists();
            $geser += 100;
        } while ($bentrok && $geser < 1000);

        $ortuBaris = [];
        $keluarga = [];   // indeks anak => data keluarga
        foreach ($anak as $i => [$namaAnak]) {
            if (isset($saudara[$i])) {
                $keluarga[$i] = $keluarga[$saudara[$i]];
                continue;
            }
            $ayah = $ayahDepan[$i % count($ayahDepan)] . ' ' . $ayahBelakang[($i * 7) % count($ayahBelakang)];
            $ibu = $ibuDepan[($i * 5) % count($ibuDepan)] . ' ' . $ibuBelakang[($i * 3) % count($ibuBelakang)];
            $akunIbu = $i % 4 !== 1;
            $pemilik = $akunIbu ? $ibu : $ayah;
            $surel = Str::slug($pemilik, '.') . ($i % 3 === 0 ? '' : $i) . '@' . self::DOMAIN_ORTU;
            $keluarga[$i] = [
                'surel' => $surel, 'ayah' => $ayah, 'ibu' => $ibu,
                'kerja_ayah' => $kerjaAyah[$i % count($kerjaAyah)], 'kerja_ibu' => $kerjaIbu[($i * 3) % count($kerjaIbu)],
                'tel_ayah' => $this->telepon(200 + $i * 2), 'tel_ibu' => $this->telepon(201 + $i * 2),
                'alamat' => sprintf('%s No. %d, RT %03d/RW %03d', $jalan[$i % count($jalan)], $this->acak->getInt(1, 60), $this->acak->getInt(1, 9), $this->acak->getInt(1, 6)),
            ];
            $ortuBaris[] = [
                'name' => $pemilik, 'email' => $surel, 'password' => $hash, 'role' => User::ORANG_TUA,
                'telepon' => $akunIbu ? $keluarga[$i]['tel_ibu'] : $keluarga[$i]['tel_ayah'],
                'created_at' => $this->sekarang->copy()->subMonths(4)->subDays($i), 'updated_at' => $this->sekarang,
            ];
        }
        User::insert($ortuBaris);
        $idOrtu = User::whereIn('email', array_column($ortuBaris, 'email'))->pluck('id', 'email');
        $jumlah['akun orang tua'] = count($ortuBaris);

        $siswaBaris = [];
        foreach ($anak as $i => [$namaAnak, $jk]) {
            $k = $kelas[intdiv($i, 12)];
            $kel = $keluarga[$i];
            $lahirTahun = $k->kelompok === 'A' ? $tahun - 5 : $tahun - 6;
            $lahir = Carbon::create($lahirTahun, 1, 1)->addDays($this->acak->getInt(180, 540));
            $kataNama = explode(' ', $namaAnak);
            $siswaBaris[] = [
                'nis' => $nisList[$i], 'nama' => $namaAnak, 'panggilan' => $kataNama[0] === 'Muhammad' ? $kataNama[1] : $kataNama[0],
                'jenis_kelamin' => $jk, 'tempat_lahir' => $kota[$i % count($kota)], 'tanggal_lahir' => $lahir->toDateString(),
                'agama' => 'Islam', 'anak_ke' => isset($saudara[$i]) ? 1 : (in_array($i, $saudara, true) ? 2 : ($i % 3) + 1),
                'alamat' => $kel['alamat'], 'kelas_id' => $k->id, 'orang_tua_id' => $idOrtu[$kel['surel']],
                'golongan_darah' => ['A', 'B', 'O', 'O', 'AB', 'B'][$i % 6], 'catatan_kesehatan' => $kesehatan[$i] ?? null,
                'tanggal_masuk' => Carbon::create($k->kelompok === 'A' ? $tahun : $tahun - 1, 7, 14)->toDateString(),
                'nama_ayah' => $kel['ayah'], 'pekerjaan_ayah' => $kel['kerja_ayah'], 'telepon_ayah' => $kel['tel_ayah'],
                'nama_ibu' => $kel['ibu'], 'pekerjaan_ibu' => $kel['kerja_ibu'], 'telepon_ibu' => $kel['tel_ibu'],
                'izin_foto_publik' => $i % 5 !== 0,
                'created_at' => $this->sekarang, 'updated_at' => $this->sekarang,
            ];
        }
        Siswa::insert($siswaBaris);
        $siswa = Siswa::whereIn('nis', $nisList)->orderBy('nis')->get()->values();
        $jumlah['siswa'] = $siswa->count();

        // ---------------- Hari sekolah (Senin–Jumat) ----------------
        $hariSekolah = [];
        for ($h = $this->sekarang->copy()->startOfDay(); count($hariSekolah) < 30; $h->subDay()) {
            if (! $h->isWeekend()) $hariSekolah[] = $h->copy();
        }
        $hariSekolah = array_reverse($hariSekolah);

        // ---------------- Absensi siswa ----------------
        $ketSakit = ['Demam', 'Batuk pilek', 'Sakit perut', 'Radang tenggorokan', 'Cacar air'];
        $ketIzin = ['Acara keluarga', 'Pulang kampung', 'Kontrol ke dokter gigi', 'Menghadiri pernikahan saudara'];
        $waliPerKelas = collect($kelas)->pluck('wali_guru_id', 'id');
        $absen = [];
        foreach ($siswa as $s) {
            $sakitSisa = 0;
            foreach ($hariSekolah as $h) {
                if ($h->isSameDay($this->sekarang)) continue;   // hari ini dibiarkan kosong: guru bisa mempraktikkan mengisi absensi
                if ($sakitSisa > 0) {
                    $status = 'sakit'; $sakitSisa--;
                } else {
                    $r = $this->acak->getInt(1, 100);
                    $status = match (true) { $r <= 92 => 'hadir', $r <= 96 => 'sakit', $r <= 99 => 'izin', default => 'alpa' };
                    if ($status === 'sakit') $sakitSisa = $this->acak->getInt(0, 2);
                }
                $ket = match ($status) {
                    'sakit' => $ketSakit[$this->acak->getInt(0, count($ketSakit) - 1)],
                    'izin' => $ketIzin[$this->acak->getInt(0, count($ketIzin) - 1)],
                    default => null,
                };
                $waktu = $h->copy()->setTime(7, $this->acak->getInt(30, 59));
                $absen[] = [
                    'siswa_id' => $s->id, 'kelas_id' => $s->kelas_id, 'guru_id' => $waliPerKelas[$s->kelas_id],
                    'tanggal' => $h->toDateString(), 'status' => $status, 'keterangan' => $ket, 'created_at' => $waktu, 'updated_at' => $waktu,
                ];
            }
        }
        foreach (array_chunk($absen, 400) as $potong) Absensi::insert($potong);
        $jumlah['catatan absensi'] = count($absen);

        // ---------------- Perkembangan (rapor) ----------------
        $periode = PerkembanganController::periodeAktif();
        $catatan = [
            'agama_moral' => ['{n} sudah hafal doa sebelum dan sesudah makan serta doa keluar rumah.', '{n} mulai terbiasa mengucap salam dan berdoa sebelum kegiatan.', '{n} sudah hafal surat Al-Fatihah dan An-Nas, sedang belajar Al-Falaq.'],
            'fisik_motorik' => ['{n} lincah bermain bola dan mampu melompat dengan satu kaki.', '{n} sudah mampu menggunting mengikuti garis lurus dengan rapi.', '{n} masih perlu latihan memegang pensil dengan benar.'],
            'kognitif' => ['{n} mampu mengelompokkan benda berdasarkan warna dan bentuk.', '{n} sudah mengenal angka 1–10 dan dapat menghitung benda.', '{n} senang menyusun puzzle dan mampu menyelesaikan puzzle 12 keping.'],
            'bahasa' => ['{n} berani bercerita di depan teman tentang pengalamannya.', '{n} sudah mengenal sebagian besar huruf dan mulai membaca suku kata.', '{n} masih malu-malu saat diminta menjawab pertanyaan, perlu terus dimotivasi.'],
            'sosial_emosional' => ['{n} mau berbagi mainan dan bergantian dengan teman.', '{n} mulai mandiri, berani ditinggal orang tua di kelas.', '{n} terkadang masih menangis saat keinginannya tidak terpenuhi.'],
            'seni' => ['{n} gemar mewarnai dengan pilihan warna yang berani dan rapi.', '{n} hafal beberapa lagu anak dan semangat bernyanyi bersama.', '{n} kreatif membuat bentuk dari plastisin.'],
        ];
        $rapor = [];
        foreach ($siswa as $s) {
            foreach (Perkembangan::ASPEK as $aspek => $label) {
                $nilai = ['MB', 'BSH', 'BSH', 'BSH', 'BSB', 'BSB'][$this->acak->getInt(0, 5)];
                $pilihan = $catatan[$aspek] ?? ['{n} menunjukkan perkembangan yang baik.'];
                $rapor[] = [
                    'siswa_id' => $s->id, 'guru_id' => $waliPerKelas[$s->kelas_id], 'periode' => $periode, 'aspek' => $aspek, 'nilai' => $nilai,
                    'catatan' => str_replace('{n}', 'Ananda ' . $s->panggilan, $pilihan[$this->acak->getInt(0, count($pilihan) - 1)]),
                    'created_at' => $this->sekarang, 'updated_at' => $this->sekarang,
                ];
            }
        }
        foreach (array_chunk($rapor, 400) as $potong) Perkembangan::insert($potong);
        $jumlah['nilai perkembangan'] = count($rapor);

        // ---------------- Kehadiran guru ----------------
        if (GuruKehadiran::aktif()) {
            $hadirGuru = [];
            foreach ($guru as $gi => $g) {
                foreach ($hariSekolah as $hi => $h) {
                    $r = $this->acak->getInt(1, 100);
                    $status = match (true) { $r <= 93 => 'hadir', $r <= 96 => 'izin', $r <= 98 => 'sakit', default => 'dinas' };
                    $hariIni = $h->isSameDay($this->sekarang);
                    $masuk = $status === 'hadir' ? sprintf('07:%02d', $this->acak->getInt(0, $r % 9 === 0 ? 50 : 28)) : null;
                    $pulang = $status === 'hadir' && ! ($hariIni && $this->sekarang->hour < 12) ? sprintf('%02d:%02d', $this->acak->getInt(11, 12), $this->acak->getInt(0, 45)) : null;
                    if ($hariIni && $this->sekarang->format('H:i') < (string) $masuk) continue;   // belum waktunya
                    $hadirGuru[] = [
                        'user_id' => $g->id, 'tanggal' => $h->toDateString(), 'status' => $status, 'jam_masuk' => $masuk, 'jam_pulang' => $pulang,
                        'keterangan' => match ($status) { 'izin' => 'Keperluan keluarga', 'sakit' => 'Demam, ada surat dokter', 'dinas' => 'Pelatihan Kurikulum Merdeka', default => null },
                        'dicatat_oleh' => $status === 'hadir' ? null : $admin->id, 'created_at' => $this->sekarang, 'updated_at' => $this->sekarang,
                    ];
                }
            }
            foreach (array_chunk($hadirGuru, 400) as $potong) GuruKehadiran::insert($potong);
            $jumlah['catatan kehadiran guru'] = count($hadirGuru);
        }

        // ---------------- Ruang Belajar (e-learning) ----------------
        if (ElearningTugas::aktifDiDatabase()) {
            $tugas = ElearningTugas::where('aktif', true)->get();
            $hasil = [];
            foreach ($siswa as $s) {
                foreach ($tugas as $t) {
                    if ($t->kelas_id !== null && (int) $t->kelas_id !== (int) $s->kelas_id) continue;
                    if ($this->acak->getInt(1, 100) > 70) continue;
                    $selesai = $this->sekarang->copy()->subDays($this->acak->getInt(0, 13))->setTime($this->acak->getInt(15, 19), $this->acak->getInt(0, 59));
                    if ($selesai->isFuture()) $selesai = $this->sekarang->copy()->subHour();
                    $hasil[] = ['tugas_id' => $t->id, 'siswa_id' => $s->id, 'bintang' => $t->bintang, 'dimainkan' => $this->acak->getInt(1, 3),
                        'gambar' => null, 'selesai_pada' => $selesai, 'created_at' => $selesai, 'updated_at' => $selesai];
                }
            }
            foreach (array_chunk($hasil, 400) as $potong) DB::table('elearning_hasil')->insert($potong);
            $jumlah['tugas belajar selesai'] = count($hasil);
        }
        if (SoalHarian::aktif()) {
            $harian = [];
            $soalPerHari = SoalHarian::jumlah();
            foreach ($siswa as $s) {
                for ($d = 6; $d >= 1; $d--) {
                    $tgl = $this->sekarang->copy()->subDays($d);
                    $dikerjakan = $this->acak->getInt(0, $soalPerHari);
                    for ($n = 1; $n <= $dikerjakan; $n++) {
                        $harian[] = ['siswa_id' => $s->id, 'tanggal' => $tgl->toDateString(), 'nomor' => $n, 'bintang' => SoalHarian::BINTANG,
                            'dimainkan' => 1, 'created_at' => $tgl->copy()->setTime(16, 0), 'updated_at' => $tgl->copy()->setTime(16, 0)];
                    }
                }
            }
            foreach (array_chunk($harian, 400) as $potong) DB::table('elearning_harian')->insert($potong);
            $jumlah['soal harian dikerjakan'] = count($harian);
        }

        // ---------------- Tagihan SPP ----------------
        $nomorKuitansi = [];
        $tagihan = [];
        foreach ($siswa as $si => $s) {
            for ($m = 3; $m >= 0; $m--) {
                $bulan = $this->sekarang->copy()->startOfMonth()->subMonths($m);
                $lunas = $m >= 2 || ($m === 1 && $si % 7 !== 3) || ($m === 0 && $si % 5 < 2);
                $baris = [
                    'siswa_id' => $s->id, 'jenis' => 'SPP', 'periode' => $bulan->translatedFormat('F Y'), 'bulan' => $bulan->toDateString(),
                    'jumlah' => 300000, 'jatuh_tempo' => $bulan->copy()->addDays(9)->toDateString(), 'status' => 'belum',
                    'metode' => null, 'no_kuitansi' => null, 'diterima_oleh' => null, 'dibayar_pada' => null,
                    'created_at' => $bulan, 'updated_at' => $bulan,
                ];
                if ($lunas) {
                    $bayar = $bulan->copy()->addDays($this->acak->getInt(1, 12))->setTime(9, $this->acak->getInt(0, 59));
                    if ($bayar->isFuture()) $bayar = $this->sekarang->copy()->subHours(2);
                    $prefix = 'KW-' . $bayar->format('Ym') . '-';
                    $nomorKuitansi[$prefix] ??= (int) substr((string) Tagihan::where('no_kuitansi', 'like', $prefix . '%')->max('no_kuitansi'), -4);
                    $baris = array_merge($baris, [
                        'status' => 'lunas', 'metode' => $si % 3 ? 'transfer' : 'tunai', 'diterima_oleh' => $admin->id, 'dibayar_pada' => $bayar,
                        'no_kuitansi' => $prefix . str_pad((string) ++$nomorKuitansi[$prefix], 4, '0', STR_PAD_LEFT), 'updated_at' => $bayar,
                    ]);
                }
                $tagihan[] = $baris;
            }
        }
        foreach (array_chunk($tagihan, 300) as $potong) Tagihan::insert($potong);
        $jumlah['tagihan SPP'] = count($tagihan);

        // ---------------- Pengumuman ----------------
        $pengumuman = [
            ['Peringatan Maulid Nabi di Sekolah', "Anak-anak diharapkan memakai baju muslim terbaik. Acara diisi shalawat bersama, kisah teladan Rasulullah, dan makan bersama.\nMohon setiap anak membawa satu jenis kue untuk dimakan bersama.", true, 9, null],
            ['Jadwal Pembagian Rapor Semester', 'Rapor perkembangan anak dibagikan langsung oleh wali kelas. Mohon ayah/bunda hadir sesuai jadwal kelas masing-masing agar bisa berdiskusi tentang perkembangan ananda.', false, 25, null],
            ['Kegiatan Manasik Haji Cilik', 'Kelompok B akan mengikuti manasik haji cilik. Anak memakai pakaian ihram (laki-laki) atau mukena putih (perempuan). Perlengkapan lain disiapkan sekolah.', false, 16, 2],
            ['Bawa bekal sayur warna-warni', 'Hari Jumat kelas A belajar tentang makanan sehat. Mohon bawakan bekal berisi sayur atau buah dengan wadah bertuliskan nama anak.', false, 4, 0],
        ];
        $buat = 0;
        foreach ($pengumuman as [$judul, $isi, $penting, $hari, $k]) {
            if (Pengumuman::where('judul', $judul)->exists()) continue;
            Pengumuman::create(['judul' => $judul, 'isi' => $isi, 'penting' => $penting, 'tanggal_acara' => $this->sekarang->copy()->addDays($hari)->toDateString(),
                'kelas_id' => $k === null ? null : $kelas[$k]->id, 'user_id' => $admin->id]);
            $buat++;
        }
        $jumlah['pengumuman'] = $buat;

        // ---------------- Pendaftaran murid baru ----------------
        $daftar = [
            ['Ammar Zhafran', 'L', 4, 'Kelompok A', 'Lutfi Hakim', 'baru', null, 1],
            ['Nayyara Qanita', 'P', 4, 'Kelompok A', 'Wulan Sari', 'baru', null, 2],
            ['Arsenio Bimantara', 'L', 5, 'Kelompok B', 'Yoga Pratama', 'diproses', 'Jadwal observasi anak hari Sabtu pukul 09.00', 4],
            ['Salma Nafisah', 'P', 3, 'Kelompok A', 'Anisa Rahmi', 'diproses', 'Menunggu fotokopi akta kelahiran', 6],
            ['Hilmi Abdurrozaq', 'L', 5, 'Kelompok B', 'Rosyid Hamdani', 'diterima', 'Diterima di Kelompok B, mulai semester depan', 9],
            ['Rumaisha Azkadina', 'P', 4, 'Kelompok A', 'Fauziah Amalia', 'diterima', 'Sudah melengkapi berkas', 12],
            ['Elvaro Damar', 'L', 7, 'Kelompok B', 'Tomi Hermawan', 'ditolak', 'Usia anak sudah melewati batas usia TK, disarankan ke SD', 15],
            ['Kayla Shezan', 'P', 4, 'Kelompok A', 'Mira Oktaviani', 'baru', null, 0],
        ];
        $baris = [];
        foreach ($daftar as $i => [$nama, $jk, $usia, $program, $ortu, $status, $cat, $hari]) {
            if (Pendaftaran::where('nama_anak', $nama)->exists()) continue;
            $waktu = $this->sekarang->copy()->subDays($hari)->setTime($this->acak->getInt(8, 21), $this->acak->getInt(0, 59));
            if ($waktu->isFuture()) $waktu = $this->sekarang->copy()->subMinutes(40);
            $baris[] = [
                'nama_anak' => $nama, 'jenis_kelamin' => $jk, 'tanggal_lahir' => $this->sekarang->copy()->subYears($usia)->subDays($this->acak->getInt(10, 300))->toDateString(),
                'program' => $program, 'nama_orang_tua' => $ortu, 'telepon' => $this->telepon(400 + $i),
                'email' => Str::slug($ortu, '.') . '@email.contoh', 'alamat' => $jalan[($i + 3) % count($jalan)] . ' No. ' . ($i * 4 + 3),
                'status' => $status, 'catatan' => $cat, 'setuju_privasi_pada' => $waktu, 'izin_foto_publik' => $i % 2 === 0,
                'created_at' => $waktu, 'updated_at' => $waktu,
            ];
        }
        if ($baris) Pendaftaran::insert($baris);
        $jumlah['pendaftaran'] = count($baris);

        // ---------------- Pesan dari halaman Kontak ----------------
        $pesan = [
            ['Herlina Susanti', 'Assalamualaikum, apakah masih ada kuota untuk Kelompok A tahun ajaran depan? Terima kasih.', false, 1],
            ['Dodi Kurnia', 'Mohon info biaya pendaftaran dan seragam untuk anak usia 5 tahun.', false, 3],
            ['Puji Astuti', 'Apakah sekolah menyediakan layanan antar jemput untuk daerah sekitar perumahan?', true, 6],
            ['Rahman Hakim', 'Terima kasih untuk acara pentas seninya kemarin, anak kami sangat senang.', true, 11],
        ];
        $baris = [];
        foreach ($pesan as $i => [$nama, $isi, $dibaca, $hari]) {
            if (Pesan::where('nama', $nama)->where('pesan', $isi)->exists()) continue;
            $waktu = $this->sekarang->copy()->subDays($hari)->setTime(10 + $i, 15);
            $baris[] = ['nama' => $nama, 'email' => Str::slug($nama, '.') . '@email.contoh', 'telepon' => $this->telepon(500 + $i), 'pesan' => $isi,
                'dibaca' => $dibaca, 'created_at' => $waktu, 'updated_at' => $waktu];
        }
        if ($baris) Pesan::insert($baris);
        $jumlah['pesan kontak'] = count($baris);

        // ---------------- Chat ----------------
        $ortuList = User::whereIn('email', array_column($ortuBaris, 'email'))->orderBy('id')->get()->values();
        $o = fn (int $i) => $ortuList[$i % $ortuList->count()];
        $kemarin = $this->sekarang->copy()->subDay();
        $chat = [
            // grup orang tua
            ['grup', null, $guru[0], 'Assalamualaikum ayah bunda. Besok anak-anak praktik wudhu, mohon dibawakan handuk kecil ya 😊', $kemarin->copy()->setTime(13, 5)],
            ['grup', null, $o(0), 'Waalaikumsalam, siap Bu Nurul. Terima kasih infonya.', $kemarin->copy()->setTime(13, 12)],
            ['grup', null, $o(3), 'Baik Bu, nanti saya siapkan.', $kemarin->copy()->setTime(13, 20)],
            ['grup', null, $guru[2], 'Info untuk kelas B1: buku tabungan anak dikumpulkan hari Kamis.', $kemarin->copy()->setTime(14, 2)],
            ['grup', null, $o(25), 'Bu Ratna, kalau tabungannya lewat transfer bisa juga?', $kemarin->copy()->setTime(14, 30)],
            ['grup', null, $guru[2], 'Bisa bun, nanti bukti transfernya dikirim ke admin sekolah ya.', $kemarin->copy()->setTime(14, 41)],
            ['grup', null, $admin, 'Pengumuman: Peringatan Maulid Nabi sudah ada di menu Pengumuman. Jazakumullah khairan.', $this->sekarang->copy()->subHours(5)],
            ['grup', null, $o(10), 'Alhamdulillah, anak saya sudah tidak sabar ikut acaranya.', $this->sekarang->copy()->subHours(4)],
            // pribadi orang tua <-> admin
            ['pribadi', $o(1), $o(1), 'Assalamualaikum, saya mau tanya, SPP bulan ini sudah saya transfer kemarin. Apakah sudah diterima?', $kemarin->copy()->setTime(19, 10)],
            ['pribadi', $o(1), $admin, 'Waalaikumsalam bunda, sudah kami terima. Kuitansinya bisa diunduh di menu Pembayaran ya.', $this->sekarang->copy()->subHours(6)],
            ['pribadi', $o(6), $o(6), 'Bu, besok anak saya izin karena kontrol ke dokter gigi.', $this->sekarang->copy()->subHours(3)],
            // pribadi guru <-> admin
            ['guru', $guru[1], $guru[1], 'Bu, stok krayon dan kertas lipat kelas A2 sudah menipis.', $kemarin->copy()->setTime(11, 40)],
            ['guru', $guru[1], $admin, 'Baik Bu Siti, besok saya belikan. Ada yang lain yang perlu ditambah?', $kemarin->copy()->setTime(12, 5)],
            ['guru', $guru[1], $guru[1], 'Lem kertas 2 botol saja Bu. Terima kasih.', $kemarin->copy()->setTime(12, 9)],
        ];
        $baris = [];
        foreach ($chat as [$jenis, $pemilik, $pengirim, $isi, $waktu]) {
            if ($waktu->isFuture()) $waktu = $this->sekarang->copy()->subMinutes(5);
            $baris[] = ['jenis' => $jenis, 'orang_tua_id' => $pemilik?->id, 'pengirim_id' => $pengirim->id, 'isi' => $isi,
                'dibaca' => $jenis !== 'grup' && $waktu->lt($this->sekarang->copy()->subHours(5)), 'created_at' => $waktu, 'updated_at' => $waktu];
        }
        if (\App\Support\Basisdata::ada('chat_pesan')) {
            ChatPesan::insert($baris);
            $jumlah['pesan chat'] = count($baris);
        }

        return $jumlah;
    }

    /** Nomor karangan 0812-0000-xxxx: tidak terdaftar, sehingga tombol WhatsApp tidak menghubungi orang sungguhan. */
    private function telepon(int $n): string
    {
        return '08120000' . str_pad((string) ($n % 10000), 4, '0', STR_PAD_LEFT);
    }
}
