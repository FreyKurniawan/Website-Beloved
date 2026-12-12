@extends('layouts.app')

@section('title', 'Detail Pesanan ' . $order->order_number)

@push('styles')
<style>
    .shop-wrap { max-width: 1080px; margin: 2rem auto; padding: 0 1.25rem; }
    .shop-grid { display: grid; grid-template-columns: 1fr 340px; gap: 1.5rem; align-items: start; }
    @media (max-width: 900px) { .shop-grid { grid-template-columns: 1fr; } }
    .shop-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 1.25rem; margin-bottom: 1rem; }
    .section-title { font-size: 1.05rem; font-weight: 700; margin-bottom: 0.8rem; color: #111827; }
    .item-box { border: 1px solid #f3f4f6; border-radius: 10px; padding: 0.9rem; margin-bottom: 0.85rem; background: #fafafa; }
    .summary-line { display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.9rem; color: #374151; }
    .summary-total { display: flex; justify-content: space-between; margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid #e5e7eb; font-weight: 800; font-size: 1.05rem; }
    .form-input, .form-select, .form-textarea { width: 100%; padding: 0.45rem 0.65rem; border: 1px solid #d1d5db; border-radius: 8px; font-size: 0.875rem; background: #fff; }
    .form-label { display: block; font-size: 0.8rem; font-weight: 600; color: #374151; margin-bottom: 0.25rem; margin-top: 0.5rem; }
    .btn-act { display: inline-flex; align-items: center; justify-content: center; padding: 0.5rem 0.95rem; border-radius: 8px; font-size: 0.85rem; font-weight: 700; border: 1px solid #d1d5db; background: #fff; color: #111827; cursor: pointer; text-decoration: none; }
    .btn-act-dark { background: #111827; color: #fff; border-color: #111827; }
    .btn-act-danger { background: #fef2f2; color: #991b1b; border-color: #fecaca; }
</style>
@endpush

@section('content')
<div class="shop-wrap">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1.25rem;">
        <div>
            <a href="{{ route('orders.index') }}" style="font-size: 0.85rem; color: #6b7280; text-decoration: none;">← Kembali ke Pesanan Saya</a>
            <h1 style="font-size: 1.55rem; font-weight: 800; margin-top: 0.25rem;">Pesanan {{ $order->order_number }}</h1>
        </div>
        <div style="font-weight: 800; font-size: 0.95rem;">
            Status: {{ $order->status_label }}
        </div>
    </div>

    <div class="shop-grid">
        <div>
            {{-- Daftar Item --}}
            <div class="shop-card">
                <h2 class="section-title">Item Pesanan</h2>

                @foreach ($order->items as $item)
                    <div class="item-box">
                        <div style="display: flex; justify-content: space-between; gap: 0.5rem;">
                            <div>
                                <strong>{{ $item->product_name }}</strong>
                                <div style="font-size: 0.84rem; color: #6b7280;">
                                    {{ $item->color }} · Ukuran {{ $item->size }} · SKU: {{ $item->sku }}
                                </div>
                                <div style="font-size: 0.85rem; margin-top: 0.2rem;">
                                    Rp {{ number_format($item->price, 0, ',', '.') }} × {{ $item->quantity }}
                                    = <strong>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</strong>
                                </div>
                            </div>
                        </div>

                        {{-- Ulasan Item (jika pesanan sudah delivered) --}}
                        @if ($order->status === 'delivered')
                            @if ($item->review)
                                <div style="margin-top: 0.75rem; padding-top: 0.65rem; border-top: 1px dashed #d1d5db; font-size: 0.85rem; color: #065f46;">
                                    <strong>Ulasan Anda:</strong> {{ $item->review->rating }}/5 ★ — "{{ $item->review->body }}"
                                </div>
                            @else
                                <details style="margin-top: 0.75rem; padding-top: 0.65rem; border-top: 1px dashed #d1d5db;">
                                    <summary style="cursor: pointer; font-weight: 700; font-size: 0.85rem; color: #111827;">Tulis Ulasan Produk</summary>
                                    <form method="POST" action="{{ route('reviews.store') }}" enctype="multipart/form-data" style="margin-top: 0.5rem;">
                                        @csrf
                                        <input type="hidden" name="order_item_id" value="{{ $item->id }}">

                                        <label class="form-label">Rating (1 - 5)</label>
                                        <select name="rating" class="form-select" required>
                                            <option value="5">5 - Sangat Puas</option>
                                            <option value="4">4 - Puas</option>
                                            <option value="3">3 - Cukup</option>
                                            <option value="2">2 - Kurang</option>
                                            <option value="1">1 - Buruk</option>
                                        </select>

                                        <label class="form-label">Kesesuaian Ukuran (Fit)</label>
                                        <select name="fit" class="form-select">
                                            <option value="">-- Pilih --</option>
                                            @foreach (\App\Models\Review::FIT_LABELS as $fitVal => $fitLabel)
                                                <option value="{{ $fitVal }}">{{ $fitLabel }}</option>
                                            @endforeach
                                        </select>

                                        <label class="form-label">Highlight</label>
                                        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; font-size: 0.82rem;">
                                            @foreach (\App\Models\Review::HIGHLIGHTS as $hl)
                                                <label style="display: inline-flex; align-items: center; gap: 0.25rem;">
                                                    <input type="checkbox" name="highlights[]" value="{{ $hl }}"> {{ $hl }}
                                                </label>
                                            @endforeach
                                        </div>

                                        <label class="form-label">Ulasan Anda</label>
                                        <textarea name="body" rows="2" class="form-textarea" placeholder="Ceritakan pengalaman memakai produk..." required></textarea>

                                        <label class="form-label">Foto Produk (Opsional)</label>
                                        <input type="file" name="photo" accept="image/*" class="form-input">

                                        <button type="submit" class="btn-act btn-act-dark" style="margin-top: 0.65rem;">Kirim Ulasan</button>
                                    </form>
                                </details>
                            @endif
                        @endif

                        {{-- Ajukan Tukar Ukuran (jika shipped / delivered) --}}
                        @if (in_array($order->status, ['shipped', 'delivered'], true))
                            <details style="margin-top: 0.65rem; padding-top: 0.65rem; border-top: 1px dashed #d1d5db;">
                                <summary style="cursor: pointer; font-weight: 700; font-size: 0.85rem; color: #374151;">Ajukan Tukar Ukuran</summary>
                                <form method="POST" action="{{ route('exchanges.store') }}" style="margin-top: 0.5rem;">
                                    @csrf
                                    <input type="hidden" name="order_item_id" value="{{ $item->id }}">

                                    <label class="form-label">Ukuran Tujuan</label>
                                    <input type="text" name="desired_size" class="form-input" placeholder="Contoh: L atau XL" required>

                                    <label class="form-label">Alasan Tukar Ukuran</label>
                                    <input type="text" name="reason" class="form-input" placeholder="Contoh: Ukuran saat ini kurang pas" required>

                                    <button type="submit" class="btn-act" style="margin-top: 0.65rem;">Ajukan Penukaran</button>
                                </form>
                            </details>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Riwayat Status --}}
            <div class="shop-card">
                <h2 class="section-title">Riwayat Status Pesanan</h2>
                @foreach ($order->statusLogs as $log)
                    <div style="padding: 0.45rem 0; border-bottom: 1px solid #f3f4f6; font-size: 0.86rem;">
                        <strong>{{ \App\Models\Order::STATUS_LABELS[$log->status] ?? $log->status }}</strong>
                        <span style="color: #6b7280;">· {{ $log->created_at?->format('d M Y H:i') }}</span>
                        @if ($log->note)
                            <div style="color: #4b5563;">{{ $log->note }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Ringkasan & Aksi --}}
        <div>
            <div class="shop-card">
                <h2 class="section-title">Ringkasan Pembayaran</h2>

                <div class="summary-line">
                    <span>Subtotal</span>
                    <strong>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</strong>
                </div>
                @if ($order->discount_amount > 0)
                    <div class="summary-line" style="color: #047857;">
                        <span>Diskon {{ $order->voucher_code ? '(' . $order->voucher_code . ')' : '' }}</span>
                        <strong>-Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</strong>
                    </div>
                @endif
                <div class="summary-line">
                    <span>Ongkir ({{ $order->shipping_courier }} - {{ $order->shipping_service }})</span>
                    <strong>Rp {{ number_format($order->shipping_fee, 0, ',', '.') }}</strong>
                </div>
                @if ($order->insurance_fee > 0)
                    <div class="summary-line">
                        <span>Asuransi</span>
                        <strong>Rp {{ number_format($order->insurance_fee, 0, ',', '.') }}</strong>
                    </div>
                @endif
                <div class="summary-total">
                    <span>Total</span>
                    <span>Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                </div>

                @if ($order->payment)
                    <div style="margin-top: 0.85rem; padding-top: 0.75rem; border-top: 1px solid #f3f4f6; font-size: 0.85rem; color: #4b5563;">
                        <div>Metode: <strong>{{ strtoupper($order->payment->method) }}</strong></div>
                        <div>Ref: <strong>{{ $order->payment->reference }}</strong></div>
                        <div>Status Bayar: <strong>{{ strtoupper($order->payment->status) }}</strong></div>
                    </div>
                @endif

                <div style="margin-top: 1rem; display: flex; flex-direction: column; gap: 0.5rem;">
                    @if ($order->status === 'pending_payment')
                        <a href="{{ route('payments.show', $order) }}" class="btn-act btn-act-dark">Lanjutkan Pembayaran</a>
                    @endif

                    @if ($order->status === 'shipped')
                        <form method="POST" action="{{ route('orders.complete', $order) }}">
                            @csrf
                            <button type="submit" class="btn-act btn-act-dark" style="width: 100%;">Konfirmasi Pesanan Diterima</button>
                        </form>
                    @endif

                    @if ($order->canBeCancelled())
                        <form method="POST" action="{{ route('orders.cancel', $order) }}" style="margin-top: 0.35rem;">
                            @csrf
                            <label class="form-label" for="cancel_reason">Alasan Pembatalan</label>
                            <input id="cancel_reason" type="text" name="cancel_reason" class="form-input" placeholder="Masukkan alasan membatalkan" required>
                            <button type="submit" class="btn-act btn-act-danger" style="width: 100%; margin-top: 0.5rem;">Batalkan Pesanan</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="shop-card">
                <h2 class="section-title">Alamat Pengiriman</h2>
                <div style="font-size: 0.88rem; color: #374151;">
                    <div><strong>{{ $order->recipient_name }}</strong> ({{ $order->recipient_phone }})</div>
                    <div style="margin-top: 0.25rem;">{{ $order->shipping_address }}, {{ $order->shipping_city }}</div>
                    @if ($order->tracking_number)
                        <div style="margin-top: 0.4rem;">No. Resi: <strong>{{ $order->tracking_number }}</strong></div>
                    @endif
                    @if ($order->courier_note)
                        <div style="margin-top: 0.25rem; color: #6b7280;">Catatan: {{ $order->courier_note }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
