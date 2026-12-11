@extends('layouts.app')
 
@section('title', 'Daftar')
 
@section('content')
<div class="container" style="max-width:560px;padding-top:48px">
    <div class="auth-card">
        <h1 style="font-size:36px">Daftar akun</h1>
        <p class="eyebrow" style="margin:6px 0 24px">Buat akun untuk belanja dan lacak pesanan Anda.</p>
 
        <form method="POST" action="{{ route('register.store') }}">
            @csrf
 
            <div class="field">
                <label class="label" for="name">Nama lengkap</label>
                <input class="input" id="name" name="name" value="{{ old('name') }}">
                @error('name') <div class="error">{{ $message }}</div> @enderror
            </div>
 
            <div class="field">
                <label class="label" for="email">Email</label>
                <input class="input" type="email" id="email" name="email" value="{{ old('email') }}">
                @error('email') <div class="error">{{ $message }}</div> @enderror
            </div>
 
            <div class="field">
                <label class="label" for="phone">Nomor WhatsApp / HP</label>
                <input class="input" id="phone" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxxx">
                @error('phone') <div class="error">{{ $message }}</div> @enderror
            </div>
 
            <div class="field">
                <label class="label" for="password">Kata sandi (minimal 8 karakter)</label>
                <input class="input" type="password" id="password" name="password">
                @error('password') <div class="error">{{ $message }}</div> @enderror
            </div>
 
            <div class="field">
                <label class="label" for="password_confirmation">Konfirmasi sandi</label>
                <input class="input" type="password" id="password_confirmation" name="password_confirmation">
            </div>
 
            <label class="check" style="margin-bottom:6px">
                <input type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }}>
                Saya menyetujui Syarat &amp; Ketentuan BELOVED
            </label>
            @error('terms') <div class="error" style="margin-bottom:12px">{{ $message }}</div> @enderror
 
            <button type="submit" class="btn btn-block" style="margin-top:14px">Daftar sekarang &rarr;</button>
        </form>
 
        <p style="margin-top:20px;font-size:14px">
            Sudah punya akun? <a href="{{ route('login') }}"><strong>Masuk</strong></a>
        </p>
    </div>
</div>
@endsection
