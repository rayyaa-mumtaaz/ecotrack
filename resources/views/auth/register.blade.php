@extends('layouts.guest')

@section('title', 'Daftar')

@section('content')
    <h1 class="text-xl font-bold text-gray-900">Daftar sebagai Penyetor</h1>
    <p class="mt-1 text-sm text-gray-500">Buat akun untuk melihat riwayat setoran limbah elektronik Anda.</p>

    <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
        @csrf

        <x-form.input name="name" label="Nama lengkap" autocomplete="name" maxlength="255" autofocus required />
        <x-form.input name="email" label="Email" type="email" autocomplete="email" required />
        <x-form.input name="password" label="Password" type="password" autocomplete="new-password"
            placeholder="Minimal 8 karakter" required />
        <x-form.input name="password_confirmation" label="Ulangi password" type="password"
            autocomplete="new-password" required />

        <x-button class="w-full">Daftar</x-button>
    </form>

    <p class="mt-4 text-center text-sm text-gray-500">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-medium text-emerald-600 hover:text-emerald-700">Masuk</a>
    </p>
@endsection
