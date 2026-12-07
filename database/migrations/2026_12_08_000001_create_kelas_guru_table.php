<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu kelas bisa diampu beberapa guru: wali kelas + guru pendamping.
 * Tabel ini hanya DITAMBAH; kolom kelas.wali_guru_id tetap dipakai sebagai wali kelas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas_guru', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('peran', 12)->default('pendamping');   // wali | pendamping
            $t->unique(['kelas_id', 'user_id']);
        });

        // Wali kelas yang sudah ada ikut dicatat supaya aksesnya tidak berubah.
        $baris = DB::table('kelas')->whereNotNull('wali_guru_id')
            ->get(['id', 'wali_guru_id'])
            ->map(fn ($k) => ['kelas_id' => $k->id, 'user_id' => $k->wali_guru_id, 'peran' => 'wali'])
            ->all();
        if ($baris) DB::table('kelas_guru')->insert($baris);
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas_guru');
    }
};
