@extends('layouts.app')

@section('body')
<div class="flex min-h-screen">
    <aside class="h-screen sticky top-0 flex w-64 shrink-0 flex-col bg-slate-900 text-white">
        <div class="border-b border-slate-700 px-5 py-5">
            <div class="flex items-center gap-3">
                <div class="mx-logo">KJG</div>
                <div>
                    <p class="text-xs text-slate-400">MEMU AFRIKA</p>
                    <p class="font-bold">Admin Portal</p>
                </div>
            </div>
        </div>
        <nav class="flex-1 overflow-y-auto p-3">
            @foreach([
                'admin.projects' => 'Proyek Ekspor & CCTV',
                'admin.master' => 'Master PT & Barang',
                'admin.transactions' => 'Transaksi IT Inventory',
            ] as $route => $label)
                <a href="{{ route($route) }}" class="sidebar-link {{ request()->routeIs($route) ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
            @if(auth()->user()->role === 'super_admin')
                <a href="{{ route('admin.users') }}" class="sidebar-link {{ request()->routeIs('admin.users') ? 'active' : '' }}">Manajemen Pengguna</a>
                <a href="{{ route('admin.audit') }}" class="sidebar-link {{ request()->routeIs('admin.audit') ? 'active' : '' }}">Audit Log</a>
            @endif
        </nav>
        <div class="shrink-0 border-t border-slate-700 p-4">
            <p class="text-sm font-bold">{{ auth()->user()->name }}</p>
            <p class="mb-3 text-xs text-slate-400">{{ auth()->user()->role }}</p>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="w-full rounded-lg bg-slate-700 px-3 py-2 text-sm font-bold hover:bg-slate-600">Logout</button>
            </form>
        </div>
    </aside>
    <main class="min-w-0 flex-1 p-6 md:p-8">
        @yield('content')
    </main>
</div>
@endsection
