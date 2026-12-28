@extends('layouts.app')

@section('title', 'Pesanan Saya')

@push('styles')
<style>
    .shop-wrap {
        max-width: 1040px;
        margin: 2rem auto;
        padding: 0 1.25rem;
    }

    .filter-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-bottom: 1.25rem;
    }

    .tab-link {
        padding: 0.45rem 0.9rem;
        border-radius: 999px;
        border: 1px solid #d1d5db;
        background: #fff;
        color: #374151;
        font-size: 0.85rem;
        font-weight: 600;
        text-decoration: none;
    }

    .tab-link.active {
        background: #111827;
        color: #fff;
        border-color: #111827;
    }

    .order-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 1.25rem;
        margin-bottom: 1rem;
    }

    .order-head {
        display: flex;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.5rem;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid #f3f4f6;
    }

    .order-foot {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.75rem;
        padding-top: 0.85rem;
        margin-top: 0.75rem;
        border-top: 1px solid #f3f4f6;
    }

    .btn-sm {
        display: inline-flex;
        align-items: center;
        padding: 0.45rem 0.85rem;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid #d1d5db;
        color: #111827;
        background: #fff;
    }

    .btn-sm-dark {
        background: #111827;
        color: #fff;
        border-color: #111827;
    }
</style>
@endpush

@section('content')
<div class="shop-wrap">
    <h1 style="font-size: 1.6rem; font-weight: 800; margin-bottom: 1rem;">Pesanan Saya</h1>
    <p style="margin-bottom:1rem"><a href="{{ route('reviews.index') }}">Lihat ulasan saya</a></p>

    <div class="filter-tabs">
        <a href="{{ route('orders.index') }}" class="tab-link {{ $currentStatus === 'all' ? 'active' : '' }}">Semua</a>
        @foreach ($statusLabels as $code => $label)
        <a href="{{ route('orders.index', ['status' => $code]) }}" class="tab-link {{ $currentStatus === $code ? 'active' : '' }}">
            {{ $label }}
        </a>
        @endforeach
    </div>

    @forelse ($orders as $order)
    <div class="order-card">
        <div class="order-head">
            <div>
                <strong>{{ $order->order_number }}</strong>
                <span style="color: #6b7280; font-size: 0.85rem; margin-left: 0.5rem;">
                    {{ $order->created_at?->format('d M Y H:i') }}
                </span>
            </div>
            <span style="font-weight: 700; font-size: 0.88rem; color: #111827;">
                {{ $order->status_label }}
            </span>
        </div>

        <div style="margin-top: 0.75rem; font-size: 0.9rem; color: #374151;">
            @foreach ($order->items as $item)
            <div style="margin-bottom: 0.3rem;">
                {{ $item->product_name }} ({{ $item->color }} · {{ $item->size }}) × {{ $item->quantity }}
                — <strong>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</strong>
            </div>
            @endforeach
        </div>

        <div class="order-foot">
            <div>
                <span style="font-size: 0.85rem; color: #6b7280;">Total Pesanan:</span>
                <strong style="font-size: 1rem; margin-left: 0.3rem;">Rp {{ number_format($order->total, 0, ',', '.') }}</strong>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                @if ($order->status === 'pending_payment')
                <a href="{{ route('payments.show', $order) }}" class="btn-sm btn-sm-dark">Bayar Sekarang</a>
                @endif
                <a href="{{ route('orders.show', $order) }}" class="btn-sm">Detail Pesanan</a>
            </div>
        </div>
    </div>
    @empty
    <div class="order-card" style="text-align: center; padding: 2.5rem 1rem; color: #6b7280;">
        Belum ada pesanan untuk filter ini.
    </div>
    @endforelse

    <div style="margin-top: 1rem;">
        {{ $orders->links() }}
    </div>
</div>
@endsection