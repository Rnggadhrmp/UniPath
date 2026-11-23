@extends('layouts.admin-auth')

@section('title', 'Masuk Admin')

@section('content')
<main class="flex min-h-screen items-center justify-center px-4 py-10 sm:px-6">
    <section class="w-full max-w-md" aria-labelledby="login-heading">
        <a href="{{ url('/') }}" class="inline-flex min-h-12 items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-600">
            <span class="grid size-11 place-items-center rounded-2xl bg-indigo-600 text-xl font-bold text-white" aria-hidden="true">U</span>
            <span class="text-lg font-semibold tracking-tight">UniPath <span class="font-normal text-slate-500">Admin</span></span>
        </a>

        <div class="mt-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <p class="text-sm font-semibold text-indigo-700">Ruang administrasi</p>
            <h1 id="login-heading" class="mt-2 text-3xl font-semibold tracking-tight">Selamat datang</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Masuk dengan akun administrator UniPath.</p>

            <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-5 text-amber-900" role="note">
                Data yang ditampilkan pada lingkungan ini merupakan simulasi, bukan inventaris resmi kampus.
            </div>

            @if ($errors->any())
                <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert" aria-live="polite">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.store') }}" class="mt-6 space-y-5">
                @csrf
                <div>
                    <label for="login_id" class="mb-2 block text-sm font-medium text-slate-800">Login ID</label>
                    <input id="login_id" name="login_id" type="text" value="{{ old('login_id') }}" required maxlength="40" autocomplete="username" autofocus
                        class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 text-base outline-none transition focus-visible:border-indigo-600 focus-visible:ring-2 focus-visible:ring-indigo-600/20">
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-medium text-slate-800">Kata sandi</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                        class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 text-base outline-none transition focus-visible:border-indigo-600 focus-visible:ring-2 focus-visible:ring-indigo-600/20">
                </div>
                <button type="submit" class="min-h-12 w-full rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-700">
                    Masuk ke Admin
                </button>
            </form>
        </div>
        <p class="mt-5 text-center text-xs leading-5 text-slate-500">Akses hanya untuk akun admin aktif.</p>
    </section>
</main>
@endsection
