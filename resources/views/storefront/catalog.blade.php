@extends('layouts.app')

@section('title', 'Katalog')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/storefront.css') }}">
@endpush

@section('content')
<div class="container section">
    <p class="eyebrow">Katalog / Pencarian terfilter</p>
    <h1 class="hero-title" style="font-size:48px">Katalog produk</h1>

    <form method="GET" action="{{ route('catalog.index') }}" class="catalog-layout">
        <aside class="filters">
            <div class="field">
                <label class="label" for="q">Cari</label>
                <input class="input" id="q" name="q" value="{{ request('q') }}" placeholder="Nama, SKU, atau bahan">
            </div>

            <div class="field">
                <span class="label">Kategori</span>
                <label class="check"><input type="radio" name="category" value="" {{ request('category') ? '' : 'checked' }}> Semua</label>
                @foreach ($categories as $category)
                <label class="check">
                    <input type="radio" name="category" value="{{ $category->slug }}" {{ request('category') === $category->slug ? 'checked' : '' }}>
                    {{ $category->name }} ({{ $category->products_count }})
                </label>
                @endforeach
            </div>

            <div class="field">
                <span class="label">Harga normal (Rp)</span>
                <div class="grid grid-2" style="gap:8px">
                    <input class="input" type="number" min="0" name="min_price" value="{{ request('min_price') }}" placeholder="Min">
                    <input class="input" type="number" min="0" name="max_price" value="{{ request('max_price') }}" placeholder="Maks">
                </div>
            </div>

            <div class="field">
                <span class="label">Ukuran</span>
                <div class="size-grid">
                    @foreach ($sizes as $size)
                    <label class="size-opt">
                        <input type="checkbox" name="sizes[]" value="{{ $size }}" {{ in_array($size, (array) request('sizes', [])) ? 'checked' : '' }}>
                        <span>{{ $size }}</span>
                    </label>
                    @endforeach
                </div>
            </div>

            <div class="field">
                <label class="label" for="sort">Urutkan</label>
                <select class="select" id="sort" name="sort">
                    @foreach (['terbaru' => 'Paling sesuai', 'termurah' => 'Harga terendah', 'termahal' => 'Harga tertinggi', 'nama' => 'Nama A-Z', 'nama_desc' => 'Nama Z-A'] as $value => $label)
                    <option value="{{ $value }}" {{ request('sort', 'terbaru') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <button class="btn btn-block" type="submit">Terapkan filter</button>
            <a href="{{ route('catalog.index') }}" class="btn btn-block btn-outline" style="margin-top:8px">Reset filter</a>
        </aside>

        <section>
            @if (request('q'))
            <p class="eyebrow" style="margin-bottom:16px">
                Hasil pencarian untuk {{ request('q') }}
            </p>
            @endif

            <!-- untuk min_price -->
            @if (request()->filled('min_price'))
            <p class="eyebrow" style="margin-bottom:16px">
                Harga minimal Rp {{ number_format(request('min_price'), 0, ',', '.') }}
            </p>
            @endif

            <!-- untuk max_price -->
            @if (request('max_price')) 
            <p class="eyebrow" style="margin-bottom:16px">
                Harga maksimal Rp {{ number_format(request('max_price'), 0, ',', '.') }}
            </p>
            @endif

            <!-- untuk sizes -->
            @if (request('sizes'))
            <p class="eyebrow" style="margin-bottom:16px">
                Ukuran: {{ implode(', ', (array) request('sizes')) }}
            </p>
            @endif

        
            <p class="eyebrow" style="margin-bottom:16px">
                Menampilkan {{ $products->count() }} dari {{ $products->total() }} produk (total live {{ $totalLive }})
            </p>

            @if ($products->isEmpty())
            <div class="card">Tidak ada produk yang cocok dengan filter. Coba ubah atau reset filter.</div>
            @else
            <div class="grid grid-3">
                @foreach ($products as $product)
                @include('storefront._product-card', ['product' => $product])
                @endforeach
            </div>
            @endif

            {{ $products->links() }}
        </section>
    </form>
</div>
@endsection