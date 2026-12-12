@extends('layouts.app')

@section('title', 'Pembayaran ' . $order->order_number)

@push('styles')
<style>
    .shop-wrap { max-width: 780px; margin: 2rem auto; padding: 0 1.25rem; }
    .shop-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 1.5rem; margin-bottom: 1rem; }
    .pay-row { display: flex; justify-content: space-between; padding: 0.55rem 0; border-bottom: 1px solid #f3f4f6; font-size: 0.92rem; }
    .pay-row:last-child { border-bottom: none; }
    .ref-box { background: #f9fafb; border: 1px dashed #9ca3af; border-radius: 10px; padding: 1rem; text-align: center; margin: 1rem 0; }
    .badge-status { display: inline-block; padding: 0.2rem 0.6rem; border-radius: 999px; font-size: 0.78rem; font-weight: 700; background: #fef3c7; color: #92400e; }
    .badge-paid { background: #d1fae5; color: #065f46; }
    .badge-exp { background: #fee2e2; color: #991b1b; }
    .btn-pay { width: 100%; padding: 0.8rem 1rem; border-radius: 8px; background: #111827; color: #fff; font-weight: 700; font-size: 0.95rem; border: none; cursor: pointer; }
    .btn-pay:hover { background: #1f2937; }
    .btn-link-sec { display: inline-block; margin-top: 0.75rem; color: #374151; font-size: 0.9rem; font-weight: 600; text-decoration: none; }
</style>
@endpush

@section('content')
<div class="shop-wrap">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
        <h1 style="font-size: 1.5rem; font-weight: 800;">Pembayaran · {{ $order->order_number }}</h1>
        @if ($payment)
            <span class="badge-status {{ $payment->status === 'paid' ? 'badge-paid' : ($payment->status === 'expired' ? 'badge-exp' : '') }}">
                {{ strtoupper($payment->status) }}
            </span>
        @endif
    </div>

    <div class="shop-card">
        <div class="pay-row">
            <span>Metode Pembayaran</span>
            <strong>{{ strtoupper($payment->method ?? '-') }}{{ ! empty($payment->channel) ? ' (' . $payment->channel . ')' : '' }}</strong>
        </div>
        <div class="pay-row">
            <span>Total Tagihan</span>
            <strong style="font-size: 1.05rem;">Rp {{ number_format($order->total, 0, ',', '.') }}</strong>
        </div>
        @if ($payment?->expires_at)
            <div class="pay-row">
                <span>Batas Waktu Bayar</span>
                <strong>{{ $payment->expires_at->format('d M Y H:i') }}</strong>
            </div>
        @endif

        @if ($payment)
            <div class="ref-box">
                <div style="font-size: 0.8rem; color: #6b7280; margin-bottom: 0.25rem;">
                    {{ $payment->method === 'va' ? 'Nomor Virtual Account' : 'Kode Referensi QRIS' }}
                </div>
                <div style="font-size: 1.25rem; font-weight: 800; letter-spacing: 0.06em; color: #111827;">
                    {{ $payment->reference }}
                </div>
            </div>
        @endif

        @if ($order->status === 'pending_payment' && $payment && $payment->status !== 'expired')
            <form method="POST" action="{{ route('payments.confirm', $order) }}">
                @csrf
                <button type="submit" class="btn-pay">Konfirmasi Pembayaran Lunas</button>
            </form>
        @endif

        <div style="text-align: center;">
            <a href="{{ route('orders.show', $order) }}" class="btn-link-sec">Lihat Detail Pesanan →</a>
        </div>
    </div>
</div>
@endsection
