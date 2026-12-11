@extends('layouts.app')
 
@section('title', 'Masuk')
 
@section('content')
<div class="container">
    <a href="{{ route('home') }}" class="eyebrow" style="display:inline-block;margin-top:24px">&larr; Kembali ke storefront</a>
 
    <div class="auth-wrap">
        <div class="auth-visual">
            <div><span class="badge badge-soft">Edition 04</span></div>
            <div>
                <p class="eyebrow" style="color:#bbb">Jakarta</p>
                <h2>Selamat datang kembali</h2>
            </div>
        </div>
 
        <div>
            <div class="auth-card">
                <div class="tabs">
                    <a href="{{ route('login', ['tab' => 'customer']) }}" class="{{ $tab === 'customer' ? 'is-active' : '' }}">Pelanggan</a>
                    <a href="{{ route('login', ['tab' => 'admin']) }}" class="{{ $tab === 'admin' ? 'is-active' : '' }}">Admin</a>
                </div>
 
                <h1 style="font-size:36px">Masuk ke akun</h1>
                <p class="eyebrow" style="margin:6px 0 24px">Masuk untuk melihat pesanan dan profil Anda.</p>
 
                <form method="POST" action="{{ route('login.store') }}">
                    @csrf
                    <input type="hidden" name="tab" value="{{ $tab }}">
 
                    <div class="field">
                        <label class="label" for="login">Email / Nomor HP</label>
                        <input class="input" id="login" name="login" value="{{ old('login') }}"
                               placeholder="email@domain.com atau +62..." autofocus>
                        @error('login') <div class="error">{{ $message }}</div> @enderror
                    </div>
 
                    <div class="field">
                        <label class="label" for="password">
                            <span>Kata sandi</span>
                            <a href="{{ route('password.request') }}" class="eyebrow">Lupa sandi?</a>
                        </label>
                        <input class="input" type="password" id="password" name="password" placeholder="........">
                        @error('password') <div class="error">{{ $message }}</div> @enderror
                    </div>
 
                    <label class="check">
                        <input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini
                    </label>
 
                    <button type="submit" class="btn btn-block" style="margin-top:22px">Masuk sekarang &rarr;</button>
                </form>
 
                @if ($tab === 'customer')
                    <p style="margin-top:24px;font-size:14px">
                        Belum punya akun?
                        <a href="{{ route('register') }}"><strong>Daftar sekarang &rarr;</strong></a>
                    </p>
                @endif
            </div>
 
            @if ($tab === 'customer')
                <p style="margin-top:12px;font-size:13px">
                    Masuk sebagai Pengelola Toko
                    <a href="{{ route('login', ['tab' => 'admin']) }}"><strong>LOGIN ADMIN &rarr;</strong></a>
                </p>
            @endif
        </div>
    </div>
</div>
@endsection
