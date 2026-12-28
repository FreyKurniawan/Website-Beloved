@extends('layouts.admin')

@section('title', 'Pesanan')
@section('crumb', 'Pesanan')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('content')
<div class="page-head">
    <div>
        <h1>Daftar pesanan</h1>
        <p class="muted">Lihat pesanan masuk, kirim barang, dan perbarui status.</p>
    </div>
    <a href="{{ route('admin.orders.export', request()->query()) }}" class="btn btn-soft">Unduh CSV</a>
</div>

<div class="stat-grid">
    <div class="stat">
        <p class="eyebrow">Total bulan ini</p>
        <p class="value">{{ $monthCount }}</p>
    </div>
    <div class="stat">
        <p class="eyebrow">Selesai (bulan ini)</p>
        <p class="value">{{ $deliveredCount }}</p>
    </div>
    <div class="stat">
        <p class="eyebrow">Sedang dikirim</p>
        <p class="value">{{ $shippedCount }}</p>
    </div>
    <div class="stat">
        <p class="eyebrow">Perlu diproses</p>
        <p class="value">{{ $toProcess }}</p>
    </div>
</div>

<div class="tabs" style="grid-template-columns:none;grid-auto-flow:column;overflow-x:auto">
    <a href="{{ route('admin.orders.index') }}" class="{{ empty($filters['tab']) ? 'is-active' : '' }}">Semua ({{ $allCount }})</a>
    @foreach ($tabs as $key => $tab)
    <a href="{{ route('admin.orders.index', ['tab' => $key]) }}" class="{{ ($filters['tab'] ?? '') === $key ? 'is-active' : '' }}">{{ $tab[0] }} ({{ $tabCounts[$key] }})</a>
    @endforeach
</div>

<form method="GET" class="filters-bar" style="margin-top:14px">
    @if (! empty($filters['tab'])) <input type="hidden" name="tab" value="{{ $filters['tab'] }}"> @endif
    <input class="input" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="No. pesanan, nama, atau resi">
    <select class="select" name="courier">
        <option value="">Semua kurir</option>
        @foreach ($couriers as $courier)
        <option value="{{ $courier }}" @selected(($filters['courier'] ?? '' )===$courier)>{{ $courier }}</option>
        @endforeach
    </select>
    <input class="input" type="month" name="month" value="{{ $filters['month'] ?? '' }}">
    <button class="btn">Terapkan</button>
    <a href="{{ route('admin.orders.index') }}" class="btn btn-outline">Reset</a>
</form>

<table class="table">
    <tr>
        <th>Order</th>
        <th>Pelanggan</th>
        <th>Item</th>
        <th>Logistik</th>
        <th>Total</th>
        <th>Status</th>
        <th></th>
    </tr>
    @forelse ($orders as $order)
    <tr>
        <td><strong>#{{ $order->order_number }}</strong><br><small class="eyebrow">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</small></td>
        <td>{{ $order->user->name }}<br><small class="eyebrow">{{ $order->user->tier_label }} / {{ $order->shipping_city }}</small></td>
        <td>{{ $order->items->count() }} produk:<br><small>{{ $order->items->pluck('product_name')->take(2)->join(', ') }}</small></td>
        <td>{{ $order->shipping_courier }} {{ $order->shipping_service }}<br><small class="eyebrow">{{ $order->tracking_number ?? 'Belum ada resi' }}</small></td>
        <td class="num"><strong>@rupiah($order->total)</strong><br><small class="eyebrow">{{ strtoupper($order->payment_method) }}</small></td>
        <td><span class="badge badge-soft">{{ $order->status_label }}</span></td>
        <td><a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm">Lihat detail</a></td>
    </tr>
    @empty
    <tr>
        <td colspan="7">Tidak ada pesanan yang cocok.</td>
    </tr>
    @endforelse
</table>

{{ $orders->links() }}
@endsection