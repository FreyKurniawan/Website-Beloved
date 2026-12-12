@extends('layouts.admin')
 
@section('title', 'Stok Gudang')
@section('crumb', 'Gudang / Stok')
 
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush
 
@section('content')
<div class="page-head">
    <div>
        <h1>Stok gudang</h1>
        <p class="muted">Pantau dan tambah stok barang toko.</p>
    </div>
    <a href="{{ route('admin.stock.export') }}" class="btn btn-soft">Unduh CSV (Excel)</a>
</div>
 
<div class="stat-grid">
    <div class="stat"><p class="eyebrow">Total unit tersedia</p><p class="value num">{{ number_format($totalUnits, 0, ',', '.') }}</p><p class="eyebrow">produk live</p></div>
    <div class="stat"><p class="eyebrow text-red">Stok hampir habis</p><p class="value text-red">{{ $criticalCount }}</p><p class="eyebrow">batas aman 15 pcs / {{ $soldOutCount }} habis</p></div>
    <div class="stat"><p class="eyebrow">Alokasi pre-order</p><p class="value num">{{ number_format($allocated, 0, ',', '.') }}</p><p class="eyebrow">produk berstatus locked</p></div>
    <div class="stat"><p class="eyebrow">Kapasitas gudang</p><p class="value">{{ $capacityPct }}%</p>
        <div class="stockbar"><i style="width:{{ $capacityPct }}%"></i></div><p class="eyebrow">{{ number_format($allUnits, 0, ',', '.') }} / {{ number_format($capacity, 0, ',', '.') }} pcs</p></div>
</div>
 
<form method="GET" class="filters-bar">
    <input class="input" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama atau kode">
    <select class="select" name="stock">
        <option value="">Semua status stok</option>
        @foreach (['aman' => 'Aman', 'kritis' => 'Kritis', 'habis' => 'Habis'] as $value => $label)
            <option value="{{ $value }}" @selected(($filters['stock'] ?? '') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <label class="check"><input type="checkbox" name="live_drop" value="1" @checked(! empty($filters['live_drop']))> Hanya drop berjalan</label>
    <button class="btn">Terapkan</button>
    <a href="{{ route('admin.stock.index') }}" class="btn btn-outline">Reset</a>
</form>
 
@forelse ($products as $product)
    @php($total = $product->total_stock)
    <section class="panel stock-row">
        <div class="stock-head">
            <div class="prod-cell">
                @if ($product->cover_url) <img class="thumb" src="{{ $product->cover_url }}" alt=""> @else <div class="thumb"></div> @endif
                <div>
                    <strong>{{ $product->name }}</strong><br>
                    <small class="eyebrow">{{ $product->sku }} / {{ $product->drop?->name }}</small>
                </div>
            </div>
            <div class="chips">
                @foreach ($product->variants as $variant)
                    <span class="chip {{ $variant->stock === 0 ? 'zero' : ($variant->stock < 5 ? 'low' : '') }}">{{ $variant->size }}: {{ $variant->stock }}</span>
                @endforeach
            </div>
            <div class="num"><a href="{{ route('admin.stock.history', $product) }}" class="btn btn-sm btn-outline" title="Riwayat stok">Riwayat</a><br><br><strong>{{ $total }} pcs</strong><br>
                @if ($product->status === 'locked')
                    <span class="badge badge-amber">Dialokasikan</span>
                @else
                    <span class="badge {{ $product->stock_status === 'aman' ? 'badge-green' : 'badge-red' }}">{{ $product->stock_status }}</span>
                @endif
            </div>
        </div>
 
        <details class="adjust">
            <summary class="btn btn-sm btn-soft">Ubah stok</summary>
            <form method="POST" action="{{ route('admin.stock.adjust', $product) }}">
                @csrf
                <div class="grid grid-3" style="gap:12px;margin-top:14px">
                    <div class="field">
                        <label class="label">Aksi</label>
                        <select class="select" name="action">
                            <option value="in">Tambah stok (+)</option>
                            <option value="out">Kurangi stok (-)</option>
                        </select>
                    </div>
                    <div class="field">
                        <label class="label">Alasan</label>
                        <select class="select" name="reason">
                            @foreach ($reasons as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label class="label">Catatan (opsional)</label>
                        <input class="input" name="note" maxlength="200">
                    </div>
                </div>
                <p class="label">Jumlah per ukuran / warna</p>
                <div class="grid grid-4" style="gap:10px">
                    @foreach ($product->variants as $variant)
                        <div>
                            <label class="eyebrow">{{ $variant->size }} / {{ $variant->color }}</label>
                            <input class="input" type="number" min="0" name="qty[{{ $variant->id }}]" placeholder="0">
                        </div>
                    @endforeach
                </div>
                <button class="btn" style="margin-top:14px">Simpan stok</button>
            </form>
        </details>
    </section>
@empty
    <div class="panel">Tidak ada produk yang cocok dengan filter.</div>
@endforelse
 
{{ $products->links() }}
 
<div class="panel">
    <div class="panel-head"><h3>10 pergerakan stok terakhir</h3></div>
    <table class="table">
        <tr><th>Waktu</th><th>Varian</th><th>Tipe</th><th>Jumlah</th><th>Alasan</th><th>Oleh</th></tr>
        @foreach ($movements as $movement)
            <tr>
                <td>{{ $movement->created_at->translatedFormat('d M, H:i') }}</td>
                <td>{{ $movement->variant->product->name }} ({{ $movement->variant->size }})</td>
                <td><span class="badge {{ $movement->type === 'IN' ? 'badge-green' : 'badge-red' }}">{{ $movement->type }}</span></td>
                <td class="num">{{ $movement->quantity }}</td>
                <td>{{ $movement->reason }}</td>
                <td>{{ $movement->user?->name ?? 'Sistem' }}</td>
            </tr>
        @endforeach
    </table>
</div>
@endsection
