@extends('layouts.user')

@section('title', 'Profil Saya')

@section('content')
    <x-page-header title="Profil Saya" description="Perbarui data akun dan ganti password Anda." />

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card title="Data Akun">
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-form.input name="name" label="Nama lengkap" :value="$user->name" maxlength="255" required />
                <x-form.input name="email" label="Email" type="email" :value="$user->email" autocomplete="email" required />
                <x-button>Simpan Perubahan</x-button>
            </form>
        </x-card>

        <x-card title="Ganti Password">
            <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-form.input name="current_password" label="Password saat ini" type="password" autocomplete="current-password" required />
                <x-form.input name="password" label="Password baru" type="password" autocomplete="new-password" placeholder="Minimal 8 karakter" required />
                <x-form.input name="password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" required />
                <x-button>Ganti Password</x-button>
            </form>
        </x-card>
    </div>
@endsection