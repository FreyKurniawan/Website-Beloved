@extends('layouts.app')

@section('title', 'Arsip')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/storefront.css') }}">
@endpush

@section('content')
<div class="container section">
    <p class="eyebrow">Zero-restock doctrine // 2024-2026</p>
    <h1 class="hero-title">Arsip koleksi<br>edisi terbatas</h1>
    <p class="lead">Koleksi edisi terbatas yang sudah habis terjual dan tidak diproduksi ulang.</p>

    <div class="tabs" style="grid-template-columns:repeat({{ $seasons->count() + 1 }},auto);max-width:720px;margin-top:24px">
        <a href="{{ route('archive.index') }}" class="{{ $activeSeason ? '' : 'is-active' }}">Semua season ({{ $seasons->count() }})</a>
        @foreach ($seasons as $season)
            <a href="{{ route('archive.index', ['season' => $season->slug]) }}"
               class="{{ $activeSeason === $season->slug ? 'is-active' : '' }}">{{ $season->name }}</a>
        @endforeach
    </div>

    <div class="grid grid-4" style="margin-top:24px">
        @forelse ($products as $product)
            <article class="pcard">
                <div class="pcard-media">
                    @if ($product->cover_url)
                        <img src="{{ $product->cover_url }}" alt="{{ $product->name }}">
                    @else
                        <div class="ph">{{ $product->name }}</div>
                    @endif
                    <div class="pcard-badges"><span class="badge badge-soft">Archived // Sold out</span></div>
                </div>
                <div class="pcard-body">
                    <p class="eyebrow">{{ $product->drop?->name }}</p>
                    <h3>{{ $product->name }}</h3>
                    <p class="price num"><s class="muted">@rupiah($product->price)</s></p>
                    <span class="eyebrow">Batch closed</span>
                </div>
            </article>
        @empty
            <div class="card">Belum ada produk arsip untuk season ini.</div>
        @endforelse
    </div>
</div>
@endsection
