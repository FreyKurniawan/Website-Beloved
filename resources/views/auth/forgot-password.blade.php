@extends('layouts.app')
 
@section('title', 'Lupa Kata Sandi')
 
@section('content')
@php($contact = \App\Models\StoreSetting::get('contact_email', 'concierge@beloved.id'))
@php($channel = old('channel', request('metode') === 'phone' ? 'phone' : 'email'))
 
<div class="container">
    @include('auth.partials.reset-topbar', ['backUrl' => route('login'), 'backLabel' => 'Kembali ke halaman masuk'])
 
    <div class="auth-wrap">
        <div class="auth-visual">
            <div><span class="badge badge-soft">Pemulihan Akun</span></div>
            <div>
                <p class="eyebrow" style="color:#bbb">Langkah 1 dari 3</p>
                <h2>Akses akun Anda kembali</h2>
            </div>
        </div>
 
        <div>
            <div class="auth-card">
                @include('auth.partials.reset-steps', ['step' => 1])
 
                <h1 style="font-size:36px">Lupa kata sandi</h1>
                <p class="eyebrow" style="margin:6px 0 24px">Masukkan email atau nomor HP terdaftar untuk menerima kode verifikasi pemulihan akun.</p>
 
                <p class="label">Metode verifikasi</p>
                <div class="tabs">
                    <a href="{{ route('password.request', ['metode' => 'email']) }}" class="{{ $channel === 'email' ? 'is-active' : '' }}">Email</a>
                    <a href="{{ route('password.request', ['metode' => 'phone']) }}" class="{{ $channel === 'phone' ? 'is-active' : '' }}">WhatsApp / SMS</a>
                </div>
 
                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <input type="hidden" name="channel" value="{{ $channel }}">
 
                    <div class="field">
                        <label class="label" for="identity">{{ $channel === 'email' ? 'Email terdaftar' : 'Nomor HP terdaftar' }}</label>
                        <input class="input" id="identity" name="identity" value="{{ old('identity') }}"
                               type="{{ $channel === 'email' ? 'email' : 'tel' }}"
                               placeholder="{{ $channel === 'email' ? 'nama@email.com' : '0812xxxxxxxx' }}" autofocus>
                        @error('identity') <div class="error">{{ $message }}</div> @enderror
                    </div>
 
                    <button type="submit" class="btn btn-block">Kirim kode verifikasi &rarr;</button>
                </form>
 
                <p class="auth-foot">
                    <span>Sudah ingat kata sandi Anda?</span>
                    <a href="{{ route('login') }}"><strong>Masuk sekarang &rarr;</strong></a>
                </p>
            </div>
 
            <p class="auth-help">
                <span>Butuh bantuan pemulihan akun?</span>
                <a href="mailto:{{ $contact }}"><strong>Hubungi kami &rarr;</strong></a>
            </p>
        </div>
    </div>
</div>
@endsection
