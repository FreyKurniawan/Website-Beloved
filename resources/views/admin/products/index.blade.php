@extends('layouts.admin')

@section('title', 'Produk & Diskon')
@section('crumb', 'Katalog / Produk')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('content')
<div class="page-head">
    <div>
        <h1>Kelola produk &amp; drops</h1>
        <p class="muted">Kelola katalog produk, kuota drop, dan stok gudang.</p>
    </div>
    <a href="{{ route('admin.products.create') }}" class="btn">+ Tambah produk baru</a>
</div>

<div class="stat-grid">
    <div class="stat"><p class="eyebrow">Produk aktif</p><p class="value">{{ $activeCount }} <small>SKU</small></p></div>
    <div class="stat"><p class="eyebrow">Total inventaris</p><p class="value num">{{ number_format($inventory, 0, ',', '.') }} <small>pcs</small></p>
        <p class="eyebrow text-red">{{ $criticalCount }} SKU kritis (&lt;15)</p></div>
    <div class="stat"><p class="eyebrow">Penjualan 7 hari</p><p class="value num">@rupiah($weekSales)</p></div>
    <div class="stat dark"><p class="eyebrow" style="color:#bbb">Rilis berikutnya</p>
        <p class="value" style="font-size:20px">{{ $nextDrop?->name ?? '-' }}</p></div>
</div>

<form method="GET" class="filters-bar">
    <input class="input" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama, SKU, atau bahan">
    <select class="select" name="category">
        <option value="">Semua kategori</option>
        @foreach ($categories as $category)
            <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
        @endforeach
    </select>
    <select class="select" name="drop">
        <option value="">Semua drop</option>
        @foreach ($drops as $drop)
            <option value="{{ $drop->slug }}" @selected(($filters['drop'] ?? '') === $drop->slug)>{{ $drop->name }}</option>
        @endforeach
    </select>
    <select class="select" name="stock">
        <option value="">Status stok: semua</option>
        @foreach (['aman' => 'Aman', 'kritis' => 'Kritis', 'habis' => 'Habis'] as $value => $label)
            <option value="{{ $value }}" @selected(($filters['stock'] ?? '') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <select class="select" name="status">
        <option value="">Status: semua</option>
        @foreach (['live', 'draft', 'locked', 'archived'] as $status)
            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
        @endforeach
    </select>
    <button class="btn">Terapkan</button>
    <a href="{{ route('admin.products.index') }}" class="btn btn-outline">Reset</a>
</form>

<table class="table">
    <tr><th>Produk</th><th>Koleksi</th><th>Ukuran</th><th>Harga</th><th>Stok</th><th>Status</th><th></th></tr>
    @forelse ($products as $product)
        @php
            $total = $product->total_stock;
        @endphp
        <tr class="{{ $product->status === 'live' && $product->stock_status !== 'aman' ? 'row-low' : '' }}">
            <td>
                <div class="prod-cell">
                    @if ($product->cover_url) <img class="thumb" src="{{ $product->cover_url }}" alt=""> @else <div class="thumb"></div> @endif
                    <div><strong>{{ $product->name }}</strong><br><small class="eyebrow">{{ $product->sku }}</small></div>
                </div>
            </td>
            <td>{{ $product->drop?->name }}<br><small class="eyebrow">{{ $product->drop?->batch_code }}</small></td>
            <td>
                <div class="chips">
                    @foreach ($product->variants as $variant)
                        <span class="chip {{ $variant->stock === 0 ? 'zero' : ($variant->stock < 5 ? 'low' : '') }}">{{ $variant->size }}@if ($variant->stock > 0 && $variant->stock < 5) ({{ $variant->stock }})@endif</span>
                    @endforeach
                </div>
            </td>
            <td class="num">
                @if ($product->discount_percent > 0)
                    <strong class="text-red">@rupiah($product->final_price)</strong> <s class="muted">@rupiah($product->price)</s>
                    <br><span class="badge badge-red">Diskon {{ $product->discount_percent }}%</span>
                @else
                    <strong>@rupiah($product->price)</strong>
                @endif
                <br><small class="eyebrow">Modal @rupiah($product->cost_price) / margin {{ $product->margin_percent }}%</small>
            </td>
            <td>
                <strong class="num">{{ $total }} pcs</strong>
                <div class="stockbar {{ $product->stock_status !== 'aman' ? 'low' : '' }}"><i @style(['width: ' . min(100, (int) round($total / 250 * 100)) . '%'])></i></div>
                <small class="eyebrow">{{ $product->stock_status }}</small>
            </td>
            @php
                $label = match (true) {
                    $product->status === 'draft' => 'Draf',
                    $product->status === 'live' && $total === 0 => 'Habis',
                    $product->status === 'live' && $product->stock_status === 'kritis' => 'Hampir habis',
                    $product->status === 'live' => 'Aktif',
                    default => ucfirst($product->status),
                };
            @endphp
            <td><span class="badge {{ $label === 'Aktif' ? '' : ($label === 'Hampir habis' ? 'badge-red' : 'badge-soft') }}">{{ $label }}</span></td>
            <td>
                <div style="display:flex;flex-direction:column;gap:6px;width:100px">
                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-soft">Ubah</a>
                <a href="{{ route('admin.stock.index', ['q' => $product->sku]) }}" class="btn btn-sm btn-soft">+ Stok</a>
                <form method="POST" action="{{ route('admin.products.destroy', $product) }}" style="display:flex;flex-direction:column;gap:6px;width:100px;"
                    onsubmit="return confirm('Hapus produk ini? Tindakan ini tidak dapat dibatalkan.')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-soft">Hapus</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="7">Tidak ada produk yang cocok dengan filter.</td></tr>
    @endforelse
</table>

{{ $products->links() }}
@endsection