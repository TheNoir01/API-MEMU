@extends('layouts.admin')
@section('title', 'Audit Log')
@section('content')
<h1 class="page-title">Audit Log</h1>
<section class="admin-card overflow-x-auto">
    <table class="inventory-table">
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Deskripsi</th><th>IP</th></tr></thead>
        <tbody>
        @foreach($logs as $log)
            <tr><td>{{ $log->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</td><td>{{ $log->user?->name ?? '-' }}</td><td>{{ $log->action }}</td><td>{{ $log->description }}</td><td>{{ $log->ip_address }}</td></tr>
        @endforeach
        </tbody>
    </table>
    <div class="mt-4">{{ $logs->links() }}</div>
</section>
@endsection
