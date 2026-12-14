@extends('layouts.admin')
@section('title', 'Proyek Ekspor & CCTV')
@section('content')
<h1 class="page-title">Proyek Ekspor &amp; Kamera CCTV</h1>
@include('admin.partials.flash')
<div class="grid gap-6 lg:grid-cols-2">
    <form method="POST" action="{{ route('admin.projects') }}" class="admin-card">
        @csrf
        <h2 class="card-title">Tambah Proyek</h2>
        <label class="field"><span>Kode Proyek</span><input name="code" required></label>
        <label class="field"><span>Nama Proyek</span><input name="name" required></label>
        <label class="field"><span>Tujuan Ekspor</span><input name="destination" required></label>
        <button class="primary-button">Simpan Proyek</button>
    </form>
    <form method="POST" action="{{ url('/admin/cameras') }}" class="admin-card">
        @csrf
        <h2 class="card-title">Tambah Kamera CCTV</h2>
        <label class="field"><span>Proyek</span><select name="project_id" required>
            @foreach($projects as $project)<option value="{{ $project->id }}">{{ $project->name }}</option>@endforeach
        </select></label>
        <label class="field"><span>Nama Kamera</span><input name="name" required></label>
        <label class="field"><span>Zona</span><input name="zone"></label>
        <label class="field"><span>URL RTSP</span><input name="rtsp_url" required type="password"></label>
        <label class="mb-4 flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked> Kamera aktif</label>
        <button class="primary-button">Simpan Kamera</button>
    </form>
</div>
<section class="admin-card mt-6">
    <h2 class="card-title">Daftar Proyek</h2>
    @foreach($projects as $project)
    <div class="border-b border-slate-100 py-4 last:border-0">
        <strong>{{ $project->code }} — {{ $project->name }}</strong>
        <span class="ml-2 text-sm text-slate-500">{{ $project->destination }} • {{ $project->cameras->count() }} kamera</span>
    </div>
    @endforeach
</section>
@endsection
