<?php

namespace App\Http\Controllers\Admin;

use App\Support\Unggah;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\User;
use App\Models\Dokumentasi;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class KelasController extends Controller
{
    public function index()
    {
        return view('admin.kelas.index', ['kelas' => Kelas::with(['wali', 'pendamping'])->withCount('siswa')->orderBy('nama')->get()]);
    }

    public function create()
    {
        return view('admin.kelas.form', ['kelas' => new Kelas, 'guru' => $this->guru()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $kelas = Kelas::create(Arr::except($data, 'pendamping'));
        $kelas->setPendamping($data['pendamping'] ?? []);
        return redirect()->route('admin.kelas.index')->with('success', 'Kelas ditambahkan.');
    }

    public function edit(Kelas $kelas)
    {
        return view('admin.kelas.form', ['kelas' => $kelas, 'guru' => $this->guru()]);
    }

    public function update(Request $request, Kelas $kelas)
    {
        $data = $this->validated($request);
        $kelas->update(Arr::except($data, 'pendamping'));
        $kelas->setPendamping($data['pendamping'] ?? []);
        return redirect()->route('admin.kelas.index')->with('success', 'Kelas diperbarui.');
    }

    public function destroy(Kelas $kelas)
    {
        if ($kelas->siswa()->exists()) {
            return back()->with('error', 'Kelas masih memiliki siswa. Pindahkan siswa ke kelas lain sebelum menghapus.');
        }
        // Foto dokumentasi kelas ikut terhapus dari database (cascade); hapus juga filenya.
        $foto = Dokumentasi::where('kelas_id', $kelas->id)->pluck('gambar')->filter()->all();
        Unggah::hapus($foto, 'local');
        $kelas->delete();
        return back()->with('success', 'Kelas dihapus.');
    }

    private function guru()
    {
        return User::where('role', User::GURU)->orderBy('name')->get();
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'nama' => 'required|string|max:50',
            'kelompok' => 'required|in:A,B,KB',
            'tahun_ajaran' => 'required|string|max:20',
            'wali_guru_id' => ['nullable', Rule::exists('users', 'id')->where('role', User::GURU)],
            'pendamping' => 'nullable|array',
            'pendamping.*' => [Rule::exists('users', 'id')->where('role', User::GURU)],
        ]);
    }
}
