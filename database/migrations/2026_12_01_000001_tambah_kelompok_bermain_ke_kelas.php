<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menambah nilai 'KB' (Kelompok Bermain) pada kolom kelas.kelompok.
 * Kolom ini dibuat sebagai enum A/B, sehingga batasannya perlu diperlebar.
 * Data yang sudah ada tidak diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE kelas DROP CONSTRAINT IF EXISTS kelas_kelompok_check');
            DB::statement("ALTER TABLE kelas ADD CONSTRAINT kelas_kelompok_check CHECK (kelompok IN ('A', 'B', 'KB'))");
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE kelas MODIFY kelompok ENUM('A', 'B', 'KB') NOT NULL");
        }
        // SQLite (dipakai untuk test) tidak perlu diubah.
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        // Kembali ke A/B hanya bila tidak ada kelas Kelompok Bermain.
        if (DB::table('kelas')->where('kelompok', 'KB')->exists()) {
            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE kelas DROP CONSTRAINT IF EXISTS kelas_kelompok_check');
            DB::statement("ALTER TABLE kelas ADD CONSTRAINT kelas_kelompok_check CHECK (kelompok IN ('A', 'B'))");
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE kelas MODIFY kelompok ENUM('A', 'B') NOT NULL");
        }
    }
};
