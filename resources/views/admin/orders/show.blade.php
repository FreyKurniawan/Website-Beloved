@extends('layouts.admin')

@section('title', 'Pesanan ' . $order->order_number)
@section('crumb', 'Pesanan / ' . $order->order_number)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/shop.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('content')
<div class="page-head">
    <div>
        <h1>#{{ $order->order_number }}</h1>
        <p class="muted">{{ $order->created_at->translatedFormat('d M Y, H:i') }} WIB / {{ $order->user->name }} ({{ $order->user->tier_label }})</p>
    </div>
    <div class="actions no-print">
        <button type="button" class="btn btn-soft" onclick="window.print()">Cetak resi</button>
        <a href="{{ route('admin.orders.index') }}" class="btn btn-outline">&larr; Daftar pesanan</a>
    </div>
</div>

<div class="split">
    <div>
        <section class="panel">
            <h3>Alur status</h3>
            @php
                $steps = [
                    'pending'   => 'Menunggu Pembayaran',
                    'paid'      => 'Pembayaran Terverifikasi',
                    'qc'        => 'Quality Control (QC)',
                    'packed'    => 'Pengemasan Pesanan',
                    'shipped'   => 'Diserahkan ke Kurir',
                    'delivered' => 'Pesanan Selesai',
                ];
                $keys = array_keys($steps);
                $currentIndex = array_search($order->status, $keys);
            @endphp

            @if ($order->status === 'cancelled')
                <p class="badge badge-red">Pesanan Dibatalkan</p>
            @elseif ($order->status === 'returned')
                <p class="badge badge-red">Pesanan Diretur</p>
            @else
                <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:8px;">
                    @foreach ($steps as $key => $label)
                        @php
                            $idx = array_search($key, $keys);
                            $done = $currentIndex !== false && $idx <= $currentIndex;
                        @endphp
                        <span class="badge {{ $done ? '' : 'badge-soft' }}">
                            {{ $done ? '✓ ' : '' }}{{ $label }}
                        </span>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="panel">
            <h3>Item pesanan</h3>
            <table class="table">
                <tr><th>Produk</th><th>SKU</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th></tr>
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $item->product_name }}<br><small class="eyebrow">{{ $item->size }} / {{ $item->color }}</small></td>
                        <td>{{ $item->sku }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td class="num">@rupiah($item->price)</td>
                        <td class="num">@rupiah($item->subtotal)</td>
                    </tr>
                @endforeach
            </table>
            <div class="totals">
                <div><span>Subtotal</span><span class="num">@rupiah($order->subtotal)</span></div>
                @if ($order->discount_amount > 0)<div><span>Voucher {{ $order->voucher_code }}</span><span class="num">- @rupiah($order->discount_amount)</span></div>@endif
                <div><span>Ongkir</span><span class="num">@rupiah($order->shipping_fee)</span></div>
                <div><span>Asuransi</span><span class="num">@rupiah($order->insurance_fee)</span></div>
                <div class="grand"><span>Total</span><span class="num">@rupiah($order->total)</span></div>
            </div>
        </section>
    </div>

    <div>
        <section class="panel">
            <h3>Pengiriman</h3>
            <p><strong>{{ $order->recipient_name }}</strong><br>{{ $order->recipient_phone }}</p>
            <p style="margin-top:8px">{{ $order->shipping_address }}, {{ $order->shipping_city }}</p>
            <p class="eyebrow" style="margin-top:8px">{{ $order->shipping_courier }} {{ $order->shipping_service }} / Resi: {{ $order->tracking_number ?? '-' }}</p>
            @if ($order->courier_note)<p class="note-box" style="margin-top:8px">Catatan kurir: {{ $order->courier_note }}</p>@endif
        </section>

        <section class="panel">
            <h3>Pembayaran</h3>
            <p>{{ strtoupper($order->payment_method) }} {{ $order->payment_channel }}</p>
            <p class="eyebrow">Status: {{ $order->payment?->status ?? '-' }}</p>
        </section>

        @if ($order->exchangeRequests->isNotEmpty())
            <section class="panel no-print">
                <h3>Pengajuan tukar size</h3>
                @foreach ($order->exchangeRequests as $exchange)
                    <div style="padding:10px 0;border-top:1px solid var(--line)">
                        <strong>{{ $exchange->orderItem->product_name }}</strong>
                        <p class="eyebrow">{{ $exchange->orderItem->size }} &rarr; {{ $exchange->desired_size }}</p>
                        <p style="margin:6px 0">"{{ $exchange->reason }}"</p>
                        <span class="badge {{ $exchange->status === 'approved' ? 'badge-green' : ($exchange->status === 'rejected' ? 'badge-red' : 'badge-amber') }}">{{ \App\Models\ExchangeRequest::STATUS_LABELS[$exchange->status] }}</span>
                        @if ($exchange->admin_note) <span class="eyebrow"> / {{ $exchange->admin_note }}</span> @endif

                        @if ($exchange->status === 'pending')
                            <form method="POST" action="{{ route('admin.exchanges.update', $exchange) }}" style="margin-top:10px">
                                @csrf @method('PATCH')
                                <input class="input" name="admin_note" placeholder="Catatan untuk pelanggan (opsional)" style="margin-bottom:8px">
                                <div class="actions">
                                    <button class="btn btn-sm" name="status" value="approved">Setujui</button>
                                    <button class="btn btn-sm btn-outline" name="status" value="rejected">Tolak</button>
                                </div>
                            </form>
                        @endif
                    </div>
                @endforeach
                <p class="eyebrow" style="margin-top:8px">Penukaran fisik dan penyesuaian stok dilakukan manual lewat halaman Stok Gudang.</p>
            </section>
        @endif

        @if ($nextStatuses)
            <section class="panel no-print">
                <h3>Ubah status</h3>
                <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                    @csrf @method('PATCH')
                    <div class="field">
                        <label class="label" for="status">Status berikutnya</label>
                        <select class="select" id="status" name="status">
                            @foreach ($nextStatuses as $next)
                                <option value="{{ $next }}">{{ \App\Models\Order::STATUS_LABELS[$next] }}</option>
                            @endforeach
                        </select>
                        @error('status') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="tracking_number">Nomor resi (wajib saat dikirim)</label>
                        <input class="input" id="tracking_number" name="tracking_number" value="{{ old('tracking_number', $order->tracking_number) }}">
                        @error('tracking_number') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="note">Catatan (opsional)</label>
                        <input class="input" id="note" name="note" maxlength="200">
                    </div>
                    <button class="btn btn-block">Simpan status</button>
                </form>
            </section>
        @else
            <section class="panel"><p class="muted">Status pesanan ini sudah final.</p></section>
        @endif
    </div>
</div>
@endsection