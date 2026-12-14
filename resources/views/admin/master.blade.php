@extends('layouts.admin')
@section('title', 'Master Data')
@section('content')
<h1 class="page-title">Master PT &amp; Barang</h1>
@include('admin.partials.flash')
<div class="grid gap-6 lg:grid-cols-2">
    <section class="admin-card">
        <h2 class="card-title">Master PT</h2>
        @foreach($companies as $company)
            <div class="border-b border-slate-100 py-3">{{ $company->code }} — {{ $company->name }}</div>
        @endforeach
    </section>
    <form method="POST" action="{{ url('/admin/items') }}" class="admin-card">
        @csrf
        <h2 class="card-title">Tambah Barang</h2>
        <label class="field"><span>PT</span><select name="company_id" required>
            @foreach($companies as $company)<option value="{{ $company->id }}">{{ $company->code }} - {{ $company->name }}</option>@endforeach
        </select></label>
        <label class="field"><span>Kode Barang</span><input name="item_code" required></label>
        <label class="field"><span>Nama Barang</span><input name="name" required></label>
        <label class="field"><span>Spesifikasi</span><input name="specification"></label>
        <label class="field"><span>Satuan</span><input name="unit" required placeholder="Pcs / Meter / Unit"></label>
        <button class="primary-button">Simpan Barang</button>
    </form>
</div>
@endsection
