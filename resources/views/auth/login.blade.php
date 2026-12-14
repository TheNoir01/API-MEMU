@extends('layouts.app')

@section('title', 'Login - Portal MEMU Afrika')

@section('body')
<main class="min-h-screen flex items-center justify-center px-5 login-bg">
    <div class="w-full max-w-md rounded-2xl border border-white/20 bg-white/95 p-8 shadow-2xl">
        <div class="mb-8 text-center">
            <div class="mx-logo mx-auto mb-4">KJG</div>
            <h1 class="text-xl font-extrabold text-slate-900">PORTAL MEMU AFRIKA</h1>
            <p class="mt-1 text-sm text-slate-500">Monitoring Bea Cukai & IT Inventory</p>
        </div>
        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif
        <form method="POST" action="{{ route('login.submit') }}" class="space-y-5">
            @csrf
            <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">Username</label>
                <input name="username" value="{{ old('username') }}" required autofocus
                    class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
            </div>
            <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
                <input type="password" name="password" required
                    class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
            </div>
            <button class="w-full rounded-lg bg-blue-700 px-4 py-3 font-bold text-white shadow-lg hover:bg-blue-800">
                Masuk ke Portal
            </button>
        </form>
    </div>
</main>
@endsection
