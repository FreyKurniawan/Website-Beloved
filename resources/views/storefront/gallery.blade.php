@extends('layouts.app')

@section('title', 'Galeri Gaya')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/storefront.css') }}">
@endpush

@section('content')
<div class="container section">
    <p class="eyebrow">Lookbook // Season 04</p>
    <h1 class="hero-title">Galeri gaya<br>Jakarta monolith</h1>
    <p class="lead">Inspirasi padu padan koleksi terbaru kami.</p>

    <div class="tabs" style="grid-template-columns:repeat(3,auto);max-width:480px;margin-top:20px">
        <a href="{{ route('gallery.index') }}" class="{{ $type ? '' : 'is-active' }}">Semua look ({{ $allCount }})</a>
        <a href="{{ route('gallery.index', ['type' => 'outerwear']) }}" class="{{ $type === 'outerwear' ? 'is-active' : '' }}">Outerwear</a>
        <a href="{{ route('gallery.index', ['type' => 'layering']) }}" class="{{ $type === 'layering' ? 'is-active' : '' }}">Layering</a>
    </div>

    @foreach ($looks as $look)
        <div class="look grid grid-2">
            <div class="ph look-media">Look {{ $look['no'] }} // {{ $look['place'] }}</div>
            <div class="look-info">
                <p class="eyebrow text-red">{{ $look['tag'] }}</p>
                <h2 style="font-size:32px;margin:8px 0">{{ $look['title'] }}</h2>
                <p>{{ $look['text'] }}</p>

                <div class="card" style="margin-top:16px">
                    <p class="eyebrow">Item dalam tampilan ini</p>
                    @foreach ($look['products'] as $item)
                        <div class="look-item">
                            <span>{{ $item->name }}</span>
                            <span class="num">@rupiah($item->final_price)</span>
                            <a href="{{ route('products.show', $item) }}" class="btn btn-sm">Lihat</a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
