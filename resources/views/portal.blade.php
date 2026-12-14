@extends('layouts.app')

@section('title', 'Portal Monitoring Bea Cukai - MEMU Afrika')

@section('body')
<div class="min-h-screen">
    <header class="portal-header">
        <div class="flex items-center gap-3">
            <div class="mx-logo">KJG</div>
            <div>
                <h1 class="text-base font-extrabold leading-tight md:text-lg">PORTAL MONITORING BEA CUKAI — MEMU Afrika</h1>
                <p class="mt-1 text-xs text-slate-300">
                    IT Inventory Barang Masuk / Keluar &amp; Live CCTV Pengerjaan Unit •
                    Tujuan: Afrika • Dokumen: PEB / BC 3.0
                </p>
            </div>
        </div>
        <div class="hidden items-center gap-3 sm:flex">
            <div id="live-clock" class="text-sm font-semibold">--:--:-- WIB</div>
            <a href="{{ route('api.export') }}" class="rounded-lg bg-emerald-600 px-4 py-3 text-sm font-bold text-white hover:bg-emerald-700">
                ↧ Ekspor Excel IT Inventory
            </a>
        </div>
    </header>

    <main class="mx-auto max-w-[1500px] px-4 py-6 md:px-6">
        @php
            $inQty = collect($inventory)->sum('in');
            $outQty = collect($inventory)->sum('out');
            $balance = collect($inventory)->sum('balance');
            $inDocs = $transactions->where('type', 'in')->unique('doc_number')->count();
            $outDocs = $transactions->where('type', 'out')->unique('doc_number')->count();
        @endphp
        <section class="grid gap-5 md:grid-cols-3">
            <article class="kpi-card kpi-green">
                <p>PEMASUKAN (BARANG MASUK)</p>
                <div><strong id="in-docs">{{ $inDocs }}</strong> <span>Dok</span></div>
                <small>Total Qty Masuk: <span id="in-qty">{{ number_format($inQty, 2) }}</span></small>
            </article>
            <article class="kpi-card kpi-red">
                <p>PENGELUARAN (BARANG KELUAR)</p>
                <div><strong id="out-docs">{{ $outDocs }}</strong> <span>Dok</span></div>
                <small>Total Qty Keluar: <span id="out-qty">{{ number_format($outQty, 2) }}</span></small>
            </article>
            <article class="kpi-card kpi-teal">
                <p>JENIS BARANG PROYEK</p>
                <div><strong id="sku-count">{{ count($inventory) }}</strong> <span>SKU</span></div>
                <small>Saldo Material Proyek: <span id="balance">{{ number_format($balance, 2) }}</span></small>
            </article>
        </section>

        <section class="panel mt-5">
            <div class="panel-head">
                <div class="font-bold">● Live CCTV Monitoring Unit — {{ $project?->name ?? 'MEMU Afrika' }}</div>
                <div class="hidden text-xs text-slate-500 md:block">Memantau pengerjaan material dan pengepakan unit ekspor secara langsung</div>
            </div>
            @if ($cameras->isEmpty())
                <div class="empty-camera">
                    <div class="camera-icon">▯</div>
                    <p>Belum ada kamera CCTV yang diaktifkan untuk proyek ini. Admin gudang dapat menambahkan kamera RTSP di menu Proyek Ekspor.</p>
                </div>
            @else
                <div class="grid gap-4 p-5 md:grid-cols-2">
                    @foreach ($cameras as $camera)
                        <div class="overflow-hidden rounded-xl border border-slate-200">
                            <div class="bg-slate-900 px-4 py-3 text-sm font-bold text-white">{{ $camera->name }}</div>
                            <div class="flex h-64 items-center justify-center bg-slate-100 text-slate-500">Stream WebRTC/HLS</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="panel mt-5">
            <div class="panel-head inventory-head">
                <div>
                    <span class="mr-2">▣</span><strong>IT Inventory Proyek {{ $project?->name ?? 'MEMU Afrika' }}</strong>
                    <span class="ml-3 text-xs font-normal text-slate-500">Diperbarui: <span id="updated-at">{{ now()->format('H.i.s') }} WIB</span></span>
                </div>
                <div class="tabs">
                    <label class="auto-refresh"><input id="auto-refresh" type="checkbox" checked> Auto-refresh (30 dtk)</label>
                    <button class="tab active" data-tab="summary">Rekap Mutasi (<span id="summary-count">{{ count($inventory) }}</span>)</button>
                    <button class="tab" data-tab="in">Barang Masuk (<span>{{ $transactions->where('type', 'in')->count() }}</span>)</button>
                    <button class="tab" data-tab="out">Barang Keluar (<span>{{ $transactions->where('type', 'out')->count() }}</span>)</button>
                </div>
            </div>
            <div class="p-4">
                <form id="inventory-filter" class="flex flex-col gap-3 md:flex-row">
                    <input name="search" placeholder="Cari barang, kode, surat jalan, dokumen pabean..."
                        class="filter-input flex-1">
                    <input type="date" name="date_from" class="filter-date">
                    <input type="date" name="date_to" class="filter-date">
                    <button type="submit" class="filter-button">⌕ Filter</button>
                    <button type="reset" class="reset-button">Reset</button>
                </form>
                <div class="mt-4 overflow-x-auto">
                    <table class="inventory-table">
                        <thead>
                            <tr>
                                <th>PT</th><th>Kode Barang</th><th>Nama Barang &amp; Spesifikasi</th><th>Satuan</th>
                                <th>Barang Masuk</th><th>Barang Keluar</th><th>Kembali</th><th>Saldo Proyek</th><th>Aktivitas Terakhir</th>
                            </tr>
                        </thead>
                        <tbody id="inventory-body">
                            @forelse ($inventory as $row)
                            <tr>
                                <td>{{ $row['company'] }}</td><td>{{ $row['code'] }}</td>
                                <td>{{ $row['name'] }} @if($row['specification'])<small>{{ $row['specification'] }}</small>@endif</td>
                                <td>{{ $row['unit'] }}</td><td>{{ number_format($row['in'], 2) }}</td>
                                <td>{{ number_format($row['out'], 2) }}</td><td>{{ number_format($row['return'], 2) }}</td>
                                <td class="font-bold">{{ number_format($row['balance'], 2) }}</td>
                                <td>{{ $row['last_activity'] }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="9" class="empty-row">Belum ada data mutasi IT Inventory untuk proyek ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>
@endsection
