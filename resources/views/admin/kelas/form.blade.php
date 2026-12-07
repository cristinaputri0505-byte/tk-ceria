@extends('layouts.dashboard')
@section('title', 'Kelas')
@section('heading', $kelas->exists ? 'Ubah kelas '.$kelas->nama : 'Tambah kelas')
@section('content')
<form method="POST" action="{{ $kelas->exists ? route('admin.kelas.update', $kelas) : route('admin.kelas.store') }}" class="bg-white rounded-3xl border border-slate-100 p-6 grid sm:grid-cols-2 gap-5 max-w-3xl">
    @csrf @if ($kelas->exists) @method('PUT') @endif
    @include('partials.field', ['name' => 'nama', 'label' => 'Nama kelas', 'value' => $kelas->nama, 'hint' => 'Contoh: A1 Matahari'])
    @include('partials.select', ['name' => 'kelompok', 'label' => 'Kelompok', 'value' => $kelas->kelompok, 'options' => ['A' => 'Kelompok A (4–5 tahun)', 'B' => 'Kelompok B (5–6 tahun)', 'KB' => 'Kelompok Bermain (3–4 tahun)']])
    @include('partials.field', ['name' => 'tahun_ajaran', 'label' => 'Tahun ajaran', 'value' => $kelas->tahun_ajaran, 'hint' => 'Contoh: 2026/2027'])
    @include('partials.select', ['name' => 'wali_guru_id', 'label' => 'Wali kelas', 'value' => $kelas->wali_guru_id, 'required' => false, 'placeholder' => 'Belum ditentukan', 'options' => $guru->pluck('name', 'id')->all()])
    @php $dipilih = collect(old('pendamping', $kelas->exists ? $kelas->pendamping->pluck('id')->all() : []))->map(fn ($i) => (int) $i)->all(); @endphp
    <fieldset class="sm:col-span-2">
        <legend class="block text-sm font-bold text-navy mb-1.5">Guru pendamping</legend>
        <div class="grid sm:grid-cols-2 gap-2">
            @foreach ($guru as $g)
                <label class="flex items-center gap-2 text-sm rounded-xl border border-slate-200 px-3 py-2">
                    <input type="checkbox" name="pendamping[]" value="{{ $g->id }}" @checked(in_array($g->id, $dipilih, true))> {{ $g->name }}@if ($g->jabatan) <span class="text-xs text-slate-500">· {{ $g->jabatan }}</span>@endif
                </label>
            @endforeach
        </div>
        <p class="text-xs text-slate-500 mt-1">Opsional. Guru pendamping bisa mengisi absensi, perkembangan, dan dokumentasi kelas ini seperti wali kelas. Wali kelas tidak perlu dicentang lagi.</p>
        @error('pendamping.*')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
    </fieldset>
    <div class="sm:col-span-2">@include('partials.form-actions', ['back' => route('admin.kelas.index')])</div>
</form>
@endsection
