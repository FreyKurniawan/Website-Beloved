@extends('layouts.app')

@section('title', 'Wishlist')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/storefront.css') }}">
@endpush

@section('content')
<div class="container section">
    <p class="eyebrow">Akun saya</p>
    <h1 class="hero-title" style="font-size:48px">Wishlist</h1>

    @if ($products->isEmpty())
    <div class="card" style="margin-top:24px">
        <p>Wishlist Anda masih kosong. Simpan produk yang Anda suka dari halaman detail produk.</p>
        <a href="{{ route('catalog.index') }}" class="btn" style="margin-top:12px">Jelajahi katalog</a>
    </div>
    @else
    <div class="grid grid-4" style="margin-top:24px">
        @foreach ($products as $product)
        <div>
            @include('storefront._product-card', ['product' => $product])
            <form method="POST" action="{{ route('wishlist.toggle', $product) }}" style="margin-top:8px">
                @csrf
                <button class="btn btn-sm btn-outline btn-block">Hapus dari wishlist</button>
            </form>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection