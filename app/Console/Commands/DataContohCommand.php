<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\DataContoh;
use Illuminate\Console\Command;

/** Sama dengan tombol "Isi data contoh" di Cek Sistem: php artisan tk:data-contoh */
class DataContohCommand extends Command
{
    protected $signature = 'tk:data-contoh';
    protected $description = 'Menambahkan data contoh (guru, kelas, siswa, orang tua, absensi, rapor, SPP, chat). Data lama tidak diubah.';

    public function handle(): int
    {
        $admin = User::where('role', User::ADMIN)->orderBy('id')->first();
        if (! $admin) {
            $this->error('Belum ada akun admin. Buat dulu dengan: php artisan tk:buat-admin');

            return self::FAILURE;
        }

        [$berhasil, $pesan, $kataSandi] = DataContoh::isi($admin);
        $berhasil ? $this->info($pesan) : $this->warn($pesan);
        if ($kataSandi) {
            $this->line('Kata sandi semua akun contoh: ' . $kataSandi . '   (contoh akun guru: ' . DataContoh::PENANDA . ')');
        }

        return $berhasil ? self::SUCCESS : self::FAILURE;
    }
}
