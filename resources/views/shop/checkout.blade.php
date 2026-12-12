@php
    $user = $user ?? auth()->user();
    $addresses = $addresses ?? ($user?->addresses ?? collect());
    $primaryAddress = $primaryAddress ?? $addresses->firstWhere('is_primary', true);
    $shippingServices = $shippingServices ?? \App\Models\ShippingService::where('is_active', true)->get();
    $insuranceFee = $insuranceFee ?? 5000;
@endphp
@extends('layouts.app')

@section('title', 'Checkout')

@push('styles')
<style>
    .shop-wrap { max-width: 1160px; margin: 2rem auto; padding: 0 1.25rem; }
    .shop-grid { display: grid; grid-template-columns: 1fr 380px; gap: 1.5rem; align-items: start; }
    @media (max-width: 900px) { .shop-grid { grid-template-columns: 1fr; } }
    .shop-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 1.25rem; margin-bottom: 1rem; }
    .section-title { font-size: 1.05rem; font-weight: 700; margin-bottom: 0.85rem; color: #111827; }
    .choice-box { display: block; border: 1px solid #d1d5db; border-radius: 10px; padding: 0.85rem 1rem; margin-bottom: 0.65rem; cursor: pointer; }
    .choice-box:hover { border-color: #111827; }
    .field-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-top: 0.75rem; }
    @media (max-width: 640px) { .field-grid { grid-template-columns: 1fr; } }
    .form-input, .form-select, .form-textarea { width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #d1d5db; border-radius: 8px; font-size: 0.9rem; }
    .form-label { display: block; font-size: 0.82rem; font-weight: 600; color: #374151; margin-bottom: 0.3rem; }
    .summary-line { display: flex; justify-content: space-between; margin-bottom: 0.6rem; font-size: 0.92rem; color: #374151; }
    .summary-total { display: flex; justify-content: space-between; margin-top: 0.85rem; padding-top: 0.85rem; border-top: 1px solid #e5e7eb; font-weight: 800; font-size: 1.08rem; color: #111827; }
    .btn-submit { width: 100%; padding: 0.8rem 1rem; border-radius: 8px; background: #111827; color: #fff; font-weight: 700; font-size: 0.95rem; border: none; cursor: pointer; margin-top: 1rem; }
    .btn-submit:hover { background: #1f2937; }
</style>
@endpush

@section('content')
<div class="shop-wrap">
    <h1 style="font-size: 1.6rem; font-weight: 800; margin-bottom: 1.25rem;">Checkout Pesanan</h1>

    <form method="POST" action="{{ route('checkout.store') }}">
        @csrf
        <div class="shop-grid">
            <div>
                {{-- 1. Alamat Pengiriman --}}
                <div class="shop-card">
                    <h2 class="section-title">1. Alamat Pengiriman</h2>

                    @if ($addresses->isNotEmpty())
                        @foreach ($addresses as $addr)
                            <label class="choice-box">
                                <input type="radio" name="address_id" value="{{ $addr->id }}" {{ (int) old('address_id', $primaryAddress?->id) === $addr->id ? 'checked' : '' }}>
                                <strong>{{ $addr->label }}</strong> · {{ $addr->recipient_name }} ({{ $addr->phone }})
                                @if ($addr->is_primary)
                                    <span style="font-size: 0.75rem; background: #111827; color: #fff; padding: 0.1rem 0.45rem; border-radius: 6px; margin-left: 0.35rem;">Utama</span>
                                @endif
                                <div style="font-size: 0.875rem; color: #4b5563; margin-top: 0.25rem;">
                                    {{ $addr->address_line }}, {{ $addr->city }} {{ $addr->postal_code }}
                                </div>
                            </label>
                        @endforeach

                        <label class="choice-box">
                            <input type="radio" name="address_id" value="" {{ old('address_id') === '' ? 'checked' : '' }}>
                            <strong>Gunakan / Masukkan Alamat Baru</strong>
                        </label>
                    @else
                        <input type="hidden" name="address_id" value="">
                    @endif

                    <div class="field-grid">
                        <div>
                            <label class="form-label" for="recipient_name">Nama Penerima</label>
                            <input id="recipient_name" type="text" name="recipient_name" value="{{ old('recipient_name', $user?->name) }}" class="form-input">
                        </div>
                        <div>
                            <label class="form-label" for="recipient_phone">No. Telepon</label>
                            <input id="recipient_phone" type="text" name="recipient_phone" value="{{ old('recipient_phone', $user?->phone) }}" class="form-input">
                        </div>
                        <div>
                            <label class="form-label" for="shipping_city">Kota / Kabupaten</label>
                            <input id="shipping_city" type="text" name="shipping_city" value="{{ old('shipping_city') }}" class="form-input">
                        </div>
                        <div>
                            <label class="form-label" for="postal_code">Kode Pos</label>
                            <input id="postal_code" type="text" name="postal_code" value="{{ old('postal_code') }}" class="form-input">
                        </div>
                    </div>

                    <div style="margin-top: 0.75rem;">
                        <label class="form-label" for="shipping_address">Alamat Lengkap</label>
                        <textarea id="shipping_address" name="shipping_address" rows="2" class="form-textarea">{{ old('shipping_address') }}</textarea>
                    </div>

                    <div style="margin-top: 0.75rem;">
                        <label class="form-label" for="courier_note">Catatan Kurir (Opsional)</label>
                        <input id="courier_note" type="text" name="courier_note" value="{{ old('courier_note') }}" class="form-input" placeholder="Contoh: Titip di pos satpam">
                    </div>
                </div>

                {{-- 2. Layanan Pengiriman --}}
                <div class="shop-card">
                    <h2 class="section-title">2. Metode Pengiriman</h2>

                    @foreach ($shippingServices as $idx => $svc)
                        <label class="choice-box">
                            <input type="radio" name="shipping_service_id" value="{{ $svc->id }}" {{ (int) old('shipping_service_id', $shippingServices->first()?->id) === $svc->id ? 'checked' : '' }}>
                            <strong>{{ $svc->courier }} - {{ $svc->service }}</strong> ({{ $svc->eta_label }})
                            <span style="float: right; font-weight: 700;">
                                Rp {{ number_format($svc->fee, 0, ',', '.') }}
                            </span>
                            @if ($svc->is_free_eligible)
                                <div style="font-size: 0.8rem; color: #047857; margin-top: 0.2rem;">
                                    Gratis ongkir jika subtotal memenuhi syarat minimum.
                                </div>
                            @endif
                        </label>
                    @endforeach

                    <label style="display: inline-flex; align-items: center; gap: 0.5rem; margin-top: 0.5rem; font-size: 0.9rem; cursor: pointer;">
                        <input type="checkbox" name="insurance" value="1" {{ old('insurance') ? 'checked' : '' }}>
                        Tambahkan Asuransi Pengiriman (Rp {{ number_format($insuranceFee, 0, ',', '.') }})
                    </label>
                </div>

                {{-- 3. Metode Pembayaran --}}
                <div class="shop-card">
                    <h2 class="section-title">3. Metode Pembayaran</h2>

                    <label class="choice-box">
                        <input type="radio" name="payment_method" value="qris" {{ old('payment_method', 'qris') === 'qris' ? 'checked' : '' }}>
                        <strong>QRIS Instant</strong> — Scan QRIS dari e-wallet atau m-banking
                    </label>

                    <label class="choice-box">
                        <input type="radio" name="payment_method" value="va" {{ old('payment_method') === 'va' ? 'checked' : '' }}>
                        <strong>Virtual Account (VA)</strong> — Transfer via Virtual Account bank
                    </label>

                    <div style="margin-top: 0.5rem;">
                        <label class="form-label" for="payment_channel">Bank / Channel Pembayaran (Opsional)</label>
                        <select id="payment_channel" name="payment_channel" class="form-select">
                            <option value="">Otomatis / Umum</option>
                            <option value="BCA" {{ old('payment_channel') === 'BCA' ? 'selected' : '' }}>BCA</option>
                            <option value="Mandiri" {{ old('payment_channel') === 'Mandiri' ? 'selected' : '' }}>Mandiri</option>
                            <option value="BNI" {{ old('payment_channel') === 'BNI' ? 'selected' : '' }}>BNI</option>
                            <option value="BRI" {{ old('payment_channel') === 'BRI' ? 'selected' : '' }}>BRI</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Ringkasan --}}
            <div>
                <div class="shop-card">
                    <h2 class="section-title">Ringkasan Item ({{ count($selectedLines) }})</h2>

                    @foreach ($selectedLines as $line)
                        <div class="summary-line">
                            <span>{{ $line['product']->name }} ({{ $line['variant']->size }}) × {{ $line['quantity'] }}</span>
                            <strong>Rp {{ number_format($line['line_subtotal'], 0, ',', '.') }}</strong>
                        </div>
                    @endforeach

                    <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 0.75rem 0;">

                    <div class="summary-line">
                        <span>Subtotal</span>
                        <strong>Rp {{ number_format($summary['subtotal'], 0, ',', '.') }}</strong>
                    </div>

                    @if ($summary['discount'] > 0)
                        <div class="summary-line" style="color: #047857;">
                            <span>Diskon Voucher</span>
                            <strong>-Rp {{ number_format($summary['discount'], 0, ',', '.') }}</strong>
                        </div>
                    @endif

                    <div class="summary-line">
                        <span>Ongkir (terendah / estimasi)</span>
                        <strong>Rp {{ number_format($shippingServices->min('fee') ?? 0, 0, ',', '.') }}</strong>
                    </div>

                    <div class="summary-total">
                        <span>Total Bayar</span>
                        <span>Diitung final saat buat pesanan</span>
                    </div>

                    <button type="submit" class="btn-submit">Buat Pesanan Sekarang</button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection