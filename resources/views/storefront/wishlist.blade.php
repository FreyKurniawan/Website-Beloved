@extends('layouts.app')

@section('title', 'Wishlist')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/storefront.css') }}">
@endpush

@section('content')
<div class="container section">
    <p class="eyebrow">Akun saya</p>
    <h1 class="hero-title" style="font-size:48px">Wishlist</h1>

    @if ($available->isNotEmpty())
    <form method="POST" action="{{ route('wishlist.store') }}" class="card" style="margin-top:24px">
        @csrf
        <h2 style="font-size:20px">Tambah produk ke wishlist</h2>
        <div class="grid grid-3" style="gap:12px;margin-top:12px">
            <div class="field">
                <label class="label" for="product_id">Produk</label>
                <select class="select" id="product_id" name="product_id">
                    @foreach ($available as $product)
                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                    @endforeach
                </select>
                @error('product_id') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label class="label" for="preferred_size">Ukuran pilihan</label>
                <input class="input" id="preferred_size" name="preferred_size" maxlength="5" placeholder="Contoh: L">
            </div>
            <div class="field">
                <label class="label" for="note">Catatan</label>
                <input class="input" id="note" name="note" maxlength="150" placeholder="Opsional">
            </div>
        </div>
        <button class="btn btn-sm" style="margin-top:12px">Simpan ke wishlist</button>
    </form>
    @endif

    @if ($items->isEmpty())
    <div class="card" style="margin-top:24px">
        <p>Wishlist Anda masih kosong. Simpan produk yang Anda suka dari halaman detail produk.</p>
        <a href="{{ route('catalog.index') }}" class="btn" style="margin-top:12px">Jelajahi katalog</a>
    </div>
    @else
    <div class="grid grid-4" style="margin-top:24px">
        @foreach ($items as $item)
        <div>
            @include('storefront._product-card', ['product' => $item->product])

            <form method="POST" action="{{ route('wishlist.update', $item) }}" style="margin-top:8px">
                @csrf @method('PUT')
                <select class="select" name="preferred_size">
                    <option value="">Ukuran belum dipilih</option>
                    @foreach ($item->product->variants->pluck('size')->unique() as $size)
                    <option value="{{ $size }}" @selected($item->preferred_size === $size)>{{ $size }}</option>
                    @endforeach
                </select>
                <input class="input" name="note" maxlength="150" value="{{ $item->note }}"
                    placeholder="Catatan" style="margin-top:6px">
                <button class="btn btn-sm btn-soft btn-block" style="margin-top:6px">Simpan catatan</button>
            </form>

            <form method="POST" action="{{ route('wishlist.destroy', $item) }}" style="margin-top:6px">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline btn-block">Hapus dari wishlist</button>
            </form>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection