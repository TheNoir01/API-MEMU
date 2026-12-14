@extends('layouts.admin')
@section('title', 'Manajemen Pengguna')
@section('content')
<h1 class="page-title">Manajemen Pengguna</h1>
@include('admin.partials.flash')
<div class="grid gap-6 lg:grid-cols-2">
    <form method="POST" action="{{ route('admin.users') }}" class="admin-card">
        @csrf
        <h2 class="card-title">Tambah Akun</h2>
        <label class="field"><span>Nama</span><input name="name" required></label>
        <label class="field"><span>Username</span><input name="username" required></label>
        <label class="field"><span>Email</span><input name="email" type="email"></label>
        <label class="field"><span>Password</span><input name="password" type="password" minlength="8" required></label>
        <label class="field"><span>Role</span><select name="role"><option value="bea_cukai">Petugas Bea Cukai</option><option value="admin_gudang">Admin Gudang</option><option value="super_admin">Super Admin</option></select></label>
        <button class="primary-button">Simpan Akun</button>
    </form>
    <section class="admin-card">
        <h2 class="card-title">Daftar Akun</h2>
        @foreach($users as $user)
            <div class="border-b border-slate-100 py-3"><strong>{{ $user->name }}</strong><span class="ml-2 text-sm text-slate-500">{{ $user->username }} • {{ $user->role }}</span></div>
        @endforeach
    </section>
</div>
@endsection
