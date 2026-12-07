<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Kelas extends Model
{
    protected $table = 'kelas';
    protected $fillable = ['nama', 'kelompok', 'tahun_ajaran', 'wali_guru_id'];

    /** Label tampilan: A, B, atau KB (Kelompok Bermain). */
    public function getKelompokLabelAttribute(): string
    {
        return $this->kelompok === 'KB' ? 'Kelompok Bermain' : 'Kelompok '.$this->kelompok;
    }

    protected static function booted(): void
    {
        // Wali kelas selalu ikut tercatat di tabel kelas_guru (dipakai untuk hak akses).
        static::saved(function (Kelas $k) {
            if (! $k->wasRecentlyCreated && ! $k->wasChanged('wali_guru_id')) return;
            DB::table('kelas_guru')->where('kelas_id', $k->id)->where('peran', 'wali')->delete();
            if ($k->wali_guru_id) {
                DB::table('kelas_guru')->updateOrInsert(
                    ['kelas_id' => $k->id, 'user_id' => $k->wali_guru_id],
                    ['peran' => 'wali']
                );
            }
        });
    }

    public function wali()
    {
        return $this->belongsTo(User::class, 'wali_guru_id');
    }

    /** Guru pendamping (selain wali kelas). */
    public function pendamping()
    {
        return $this->belongsToMany(User::class, 'kelas_guru', 'kelas_id', 'user_id')->wherePivot('peran', 'pendamping')->orderBy('name');
    }

    /** Ganti daftar guru pendamping. Wali kelas tidak ikut dihitung sebagai pendamping. */
    public function setPendamping(array $userIds): void
    {
        $ids = collect($userIds)->map(fn ($i) => (int) $i)->filter()->unique()
            ->reject(fn ($i) => $i === (int) $this->wali_guru_id)->values();

        DB::table('kelas_guru')->where('kelas_id', $this->id)->where('peran', 'pendamping')
            ->whereNotIn('user_id', $ids->all())->delete();
        foreach ($ids as $id) {
            DB::table('kelas_guru')->updateOrInsert(['kelas_id' => $this->id, 'user_id' => $id], ['peran' => 'pendamping']);
        }
    }

    /** Wali kelas atau guru pendamping kelas ini. */
    public function dikelolaOleh(?User $u): bool
    {
        if (! $u) return false;
        if ((int) $this->wali_guru_id === (int) $u->id) return true;

        return DB::table('kelas_guru')->where('kelas_id', $this->id)->where('user_id', $u->id)->exists();
    }

    public function siswa()
    {
        return $this->hasMany(Siswa::class);
    }
}
