@extends('layouts.admin')
 
@section('title', 'Pengaturan Akun')
@section('crumb', 'Pengaturan akun')
 
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/beloved.css') }}">
@endpush
 
@section('content')
<div class="page-head">
    <div>
        <h1>Pengaturan akun admin</h1>
        <p class="muted">Kelola profil admin, kata sandi, dan sesi masuk.</p>
    </div>
    <div class="card" style="padding:12px 18px">
        <strong>{{ $user->name }}</strong><br><span class="eyebrow">Pemilik Toko</span>
    </div>
</div>
 
<form method="POST" action="{{ route('admin.account.profile') }}" class="account-card">
    @csrf @method('PUT')
    <h2>Profil admin</h2>
    <div class="grid grid-2" style="gap:14px">
        <div class="field">
            <label class="label" for="name">Nama admin</label>
            <input class="input" id="name" name="name" value="{{ old('name', $user->name) }}">
            @error('name') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="label" for="email">Email admin</label>
            <input class="input" id="email" name="email" value="{{ old('email', $user->email) }}">
            @error('email') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="label" for="phone">Nomor WhatsApp</label>
            <input class="input" id="phone" name="phone" value="{{ old('phone', $user->phone) }}">
            @error('phone') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="label" for="role_label">Peran akun</label>
            <input class="input" id="role_label" value="Pemilik Toko" disabled>
        </div>
    </div>
    <div class="account-actions"><button class="btn">Simpan profil</button></div>
</form>
 
<form method="POST" action="{{ route('admin.account.password') }}" class="account-card">
    @csrf @method('PUT')
    <h2>Ubah kata sandi</h2>
    <div class="grid grid-3" style="gap:14px">
        <div class="field">
            <label class="label" for="current_password">Kata sandi lama</label>
            <input class="input" type="password" id="current_password" name="current_password">
            @error('current_password') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="label" for="password">Kata sandi baru</label>
            <input class="input" type="password" id="password" name="password" placeholder="Minimal 8 karakter">
            @error('password') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="label" for="password_confirmation">Ulangi kata sandi baru</label>
            <input class="input" type="password" id="password_confirmation" name="password_confirmation">
        </div>
    </div>
    <div class="account-actions"><button class="btn btn-soft">Perbarui kata sandi</button></div>
</form>
 
<div class="account-card" style="display:flex;justify-content:space-between;align-items:center">
    <div>
        <h2 style="border:0;margin:0;padding:0">Keluar dari akun admin</h2>
        <p class="muted" style="margin-top:6px">Akhiri sesi admin saat ini pada perangkat ini.</p>
    </div>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn btn-red">Keluar akun</button>
    </form>
</div>
@endsection
