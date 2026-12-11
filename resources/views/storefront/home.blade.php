@extends('layouts.app')

@section('title', 'Beranda')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/storefront.css') }}">
@endpush

@section('content')
<section class="hero container">
    <div class="hero-text">
        <p class="eyebrow">Koleksi 04</p>
        <h1>{{ $drop?->name ?? 'BELOVED' }}</h1>
        <p class="lead">{{ $drop?->description ?? 'Katun 450 GSM dengan potongan minimalis khas Indonesia.' }}</p>
        <div class="hero-actions">
            <a href="{{ route('catalog.index') }}" class="btn">Lihat koleksi</a>
            <a href="{{ route('archive.index') }}" class="eyebrow">Lihat arsip &rarr;</a>
        </div>
    </div>
    <div class="hero-media ph">Foto kampanye</div>
</section>

<section class="facts">
    <div class="container grid grid-4">
        <div>
            <p class="eyebrow">Bahan</p><strong>100% katun tebal</strong>
            <p class="muted">Tidak mudah menyusut</p>
        </div>
        <div>
            <p class="eyebrow">Produksi</p><strong>Edisi terbatas</strong>
            <p class="muted">Tidak diproduksi ulang</p>
        </div>
        <div>
            <p class="eyebrow">Pengiriman</p><strong>Kirim dalam 24 jam</strong>
            <p class="muted">Paket terlacak &amp; aman</p>
        </div>
        <div>
            <p class="eyebrow">Garansi</p><strong>Tukar size 7 hari</strong>
            <p class="muted">Selama segel masih utuh</p>
        </div>
    </div>
</section>

<section class="container section">
    <p class="eyebrow">Katalog</p>
    <h2 class="section-title">Koleksi Season 04</h2>
    <p class="eyebrow" style="margin-top:4px">{{ $featured->count() }} produk</p>

    <div class="grid grid-4" style="margin-top:24px">
        @foreach ($featured as $product)
        @include('storefront._product-card', ['product' => $product])
        @endforeach
    </div>

    <p style="margin-top:24px"><a href="{{ route('catalog.index') }}" class="eyebrow">Buka semua katalog &rarr;</a></p>
</section>

<section class="philosophy">
    <div class="container">
        <p class="eyebrow">Filosofi Beloved</p>
        <blockquote>"Pakaian dengan proporsi tegas dan kualitas tekstil nusantara."</blockquote>
        <p>Dirancang dengan potongan presisi dan bahan katun pilihan dari Bandung.</p>
        <div class="grid grid-3 stats" style="margin-top:24px">
            <div><span class="big">450</span>
                <p class="eyebrow">Gramasi katun</p>
            </div>
            <div><span class="big">100%</span>
                <p class="eyebrow">Produksi lokal</p>
            </div>
            <div><span class="big">&le;150</span>
                <p class="eyebrow">Pcs per koleksi</p>
            </div>
        </div>
    </div>
</section>

@guest
<section class="container section">
    <div class="vault">
        <p class="eyebrow" style="color:#bbb">Akses member</p>
        <h2>Gabung member Beloved</h2>
        <p>Dapatkan akses lebih awal untuk setiap rilis baru.</p>
        <a href="{{ route('login') }}" class="btn" style="background:#fff;color:#000;border-color:#fff">Masuk / Daftar akun</a>
        <p class="eyebrow" style="color:#bbb">Daftar cepat dalam 2 menit</p>
    </div>
</section>
@endguest
@endsection