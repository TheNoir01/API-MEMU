@extends('layouts.admin')
@section('title', 'Transaksi IT Inventory')
@section('content')
<h1 class="page-title">Transaksi IT Inventory</h1>
@include('admin.partials.flash')
<form method="POST" action="{{ url('/admin/transactions') }}" class="admin-card">
    @csrf
    <input type="hidden" name="project_id" value="{{ $project?->id }}">
    <h2 class="card-title">Catat Mutasi</h2>
    <div class="grid gap-4 md:grid-cols-3">
        <label class="field"><span>Tipe</span><select name="type" required><option value="in">Barang Masuk</option><option value="out">Barang Keluar</option><option value="return">Barang Kembali</option></select></label>
        <label class="field"><span>Barang</span><select name="item_id" required>@foreach($items as $item)<option value="{{ $item->id }}">{{ $item->item_code }} — {{ $item->name }}</option>@endforeach</select></label>
        <label class="field"><span>Qty</span><input name="qty" type="number" min="0.01" step="0.01" required></label>
        <label class="field"><span>Tanggal</span><input name="transaction_date" type="date" value="{{ now()->toDateString() }}" required></label>
        <label class="field"><span>No. Dokumen</span><input name="doc_number"></label>
        <label class="field"><span>No. Surat Jalan</span><input name="surat_jalan_number"></label>
        <label class="field"><span>Jenis Dok. Pabean</span><input name="customs_doc_type" placeholder="PEB / BC 3.0"></label>
        <label class="field"><span>No. Dok. Pabean</span><input name="customs_doc_number"></label>
        <label class="field"><span>Keterangan</span><input name="notes"></label>
    </div>
    <button class="primary-button">Simpan Transaksi</button>
</form>
<section class="admin-card mt-6 overflow-x-auto">
    <h2 class="card-title">Riwayat Transaksi</h2>
    <table class="inventory-table">
        <thead><tr><th>Tanggal</th><th>Tipe</th><th>Barang</th><th>Qty</th><th>Surat Jalan</th><th>Dok. Pabean</th></tr></thead>
        <tbody>
        @foreach($transactions as $transaction)
            @foreach($transaction->items as $line)
            <tr><td>{{ $transaction->transaction_date->format('d/m/Y') }}</td><td>{{ $transaction->type }}</td><td>{{ $line->item->item_code }} — {{ $line->item->name }}</td><td>{{ number_format($line->qty, 2) }} {{ $line->item->unit }}</td><td>{{ $transaction->surat_jalan_number }}</td><td>{{ $transaction->customs_doc_number }}</td></tr>
            @endforeach
        @endforeach
        </tbody>
    </table>
</section>
@endsection
