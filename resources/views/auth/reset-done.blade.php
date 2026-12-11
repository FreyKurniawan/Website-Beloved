@extends('layouts.app')
 
@section('title', 'Kata Sandi Diperbarui')
 
@section('content')
@php($contact = \App\Models\StoreSetting::get('contact_email', 'concierge@beloved.id'))
 
<div class="container">
    @include('auth.partials.reset-topbar', ['backUrl' => route('home'), 'backLabel' => 'Kembali ke toko'])
 
    <div class="auth-wrap">
        <div class="auth-visual">
            <div><span class="badge badge-soft">Pemulihan Akun</span></div>
            <div>
                <p class="eyebrow" style="color:#bbb">Langkah 3 dari 3</p>
                <h2>Akun Anda aman kembali</h2>
            </div>
        </div>
 
        <div>
            <div class="auth-card">
                @include('auth.partials.reset-steps', ['step' => 3])
 
                <div class="done-icon" aria-hidden="true">&check;</div>
                <h1 style="font-size:36px">Kata sandi diperbarui</h1>
                <p class="eyebrow" style="margin:6px 0 20px">
                    Kata sandi baru untuk akun BELOVED Anda telah tersimpan. Semua sesi login lama telah diamankan
                    dan Anda dapat masuk kembali sekarang.
                </p>
 
                <dl class="info-list">
                    <div><dt>Akun</dt><dd>{{ $done['email'] }}</dd></div>
                    <div><dt>Status keamanan</dt><dd class="ok">Terverifikasi &check;</dd></div>
                    <div><dt>Waktu pembaruan</dt><dd>{{ $updatedLabel }}</dd></div>
                </dl>
 
                <div class="btn-row">
                    <a href="{{ route('login') }}" class="btn">Masuk ke akun &rarr;</a>
                    <a href="{{ route('home') }}" class="btn btn-outline">Lihat toko</a>
                </div>
            </div>
 
            <p class="auth-help">
                <span>Merasa tidak melakukan perubahan ini?</span>
                <a href="mailto:{{ $contact }}"><strong>Laporkan &rarr;</strong></a>
            </p>
        </div>
    </div>
</div>
@endsection
