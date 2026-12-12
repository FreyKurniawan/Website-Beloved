@extends('layouts.admin')
 
@section('title', 'Ringkasan')
@section('crumb', 'Ringkasan hari ini')
 
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush
 
@section('content')
<div class="page-head">
    <div>
        <h1>Ringkasan toko</h1>
        <p class="muted">Pantau penjualan, stok, dan pesanan terbaru.</p>
    </div>
    <div class="actions">
        <a href="{{ route('admin.stock.index', ['stock' => 'kritis']) }}" class="btn btn-soft">Cek stok kritis</a>
        <a href="{{ route('admin.products.create') }}" class="btn">+ Produk baru</a>
    </div>
</div>
 
<div class="stat-grid">
    <div class="stat">
        <p class="eyebrow">Pendapatan bulan ini</p>
        <p class="value num">@rupiah($revenue)</p>
        <p class="eyebrow">
            @if (! is_null($growth)) {{ $growth >= 0 ? '+' : '' }}{{ $growth }}% dibanding bulan lalu @else Belum ada pembanding @endif
        </p>
    </div>
    <div class="stat">
        <p class="eyebrow">Pesanan aktif</p>
        <p class="value">{{ $activeOrders }}</p>
        <p class="eyebrow">{{ $toProcess }} perlu diproses</p>
    </div>
    <div class="stat">
        <p class="eyebrow">Total member</p>
        <p class="value">{{ number_format($customers, 0, ',', '.') }}</p>
        <p class="eyebrow">{{ $tier2Plus }} Member Prioritas dan VIP</p>
    </div>
    <div class="stat dark">
        <p class="eyebrow" style="color:#bbb">Rilis berikutnya</p>
        <p class="value" style="font-size:20px">{{ $nextDrop?->name ?? 'Belum dijadwalkan' }}</p>
        <p class="eyebrow" style="color:#bbb">{{ $nextDrop?->release_at?->translatedFormat('d M Y, H:i') }} WIB</p>
    </div>
</div>
 
<div class="split">
    <div class="panel">
        <div class="panel-head"><h3>Pesanan terbaru</h3><a href="{{ route('admin.orders.index') }}" class="eyebrow">Semua pesanan &rarr;</a></div>
        <table class="table">
            <tr><th>ID</th><th>Pelanggan</th><th>Item</th><th>Total</th><th>Status</th></tr>
            @forelse ($recent as $order)
                <tr>
                    <td><a href="{{ route('admin.orders.show', $order) }}"><strong>#{{ $order->order_number }}</strong></a></td>
                    <td>{{ $order->user->name }}<br><small class="eyebrow">{{ $order->user->tier_label }}</small></td>
                    <td>{{ $order->items->pluck('product_name')->take(2)->join(', ') }}</td>
                    <td class="num">@rupiah($order->total)</td>
                    <td><span class="badge badge-soft">{{ $order->status_label }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada pesanan.</td></tr>
            @endforelse
        </table>
    </div>
 
    <div class="panel">
        <div class="panel-head"><h3>Stok hampir habis</h3></div>
        @forelse ($critical as $product)
            <div class="alert-row">
                <span>{{ $product->name }}<br><small class="eyebrow">{{ $product->sku }}</small></span>
                <strong class="text-red">{{ $product->total_stock }} pcs</strong>
            </div>
        @empty
            <p class="muted">Semua produk live memiliki stok aman.</p>
        @endforelse
        <a href="{{ route('admin.stock.index') }}" class="btn btn-block" style="margin-top:14px">Kelola stok gudang</a>
    </div>
</div>
@endsection
