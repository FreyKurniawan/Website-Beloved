@extends('layouts.app')

@section('title', 'Keranjang Belanja')

@push('styles')
<style>
    .shop-wrap { max-width: 1160px; margin: 2rem auto; padding: 0 1.25rem; }
    .shop-grid { display: grid; grid-template-columns: 1fr 360px; gap: 1.5rem; align-items: start; }
    @media (max-width: 900px) { .shop-grid { grid-template-columns: 1fr; } }
    .shop-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 1.25rem; margin-bottom: 1rem; }
    .cart-row { display: flex; gap: 1rem; padding: 1rem 0; border-bottom: 1px solid #f3f4f6; align-items: flex-start; }
    .cart-row:last-child { border-bottom: none; }
    .cart-thumb { width: 76px; height: 92px; object-fit: cover; border-radius: 8px; background: #f3f4f6; flex-shrink: 0; }
    .cart-meta { flex: 1; min-width: 0; }
    .cart-title { font-weight: 700; font-size: 1rem; color: #111827; text-decoration: none; }
    .cart-sub { font-size: 0.875rem; color: #6b7280; margin-top: 0.2rem; }
    .cart-issue { color: #b91c1c; font-size: 0.82rem; font-weight: 600; margin-top: 0.35rem; }
    .cart-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.75rem; align-items: center; }
    .qty-input { width: 64px; padding: 0.35rem 0.5rem; border: 1px solid #d1d5db; border-radius: 8px; }
    .btn-shop { display: inline-flex; align-items: center; justify-content: center; padding: 0.55rem 1rem; border-radius: 8px; font-weight: 600; font-size: 0.875rem; border: 1px solid transparent; cursor: pointer; text-decoration: none; }
    .btn-dark { background: #111827; color: #fff; }
    .btn-dark:hover { background: #1f2937; }
    .btn-light { background: #fff; color: #374151; border-color: #d1d5db; }
    .btn-danger-link { background: none; border: none; color: #b91c1c; font-size: 0.82rem; font-weight: 600; cursor: pointer; padding: 0.25rem 0.4rem; }
    .summary-line { display: flex; justify-content: space-between; margin-bottom: 0.65rem; font-size: 0.92rem; color: #374151; }
    .summary-total { display: flex; justify-content: space-between; margin-top: 0.85rem; padding-top: 0.85rem; border-top: 1px solid #e5e7eb; font-weight: 800; font-size: 1.05rem; color: #111827; }
    .voucher-form { display: flex; gap: 0.5rem; margin-top: 0.75rem; }
    .voucher-input { flex: 1; padding: 0.45rem 0.7rem; border: 1px solid #d1d5db; border-radius: 8px; text-transform: uppercase; }
    .empty-box { text-align: center; padding: 3rem 1.5rem; }
</style>
@endpush

@section('content')
<div class="shop-wrap">
    <h1 style="font-size: 1.6rem; font-weight: 800; margin-bottom: 1.25rem;">Keranjang Belanja</h1>

    @if (empty($summary['lines']))
        <div class="shop-card empty-box">
            <p style="font-size: 1rem; color: #4b5563; margin-bottom: 1rem;">Keranjang belanja Anda masih kosong.</p>
            <a href="{{ Route::has('catalog.index') ? route('catalog.index') : url('/') }}" class="btn-shop btn-dark">Jelajahi Katalog</a>
        </div>
    @else
        @php
            $selectedIds = $summary['selected_ids'] ?? [];
            $allSelected = count($summary['lines']) > 0 && count($selectedIds) === count($summary['lines']);
        @endphp

        <div class="shop-grid">
            <div>
                <div class="shop-card">
                    <form id="select-items-form" method="POST" action="{{ route('cart.select') }}" style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 0.75rem; border-bottom: 1px solid #e5e7eb;">
                        @csrf
                        <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600; font-size: 0.9rem; cursor: pointer;">
                            <input type="checkbox" id="select-all-cart" {{ $allSelected ? 'checked' : '' }} onchange="document.querySelectorAll('.cart-item-cb').forEach(cb => cb.checked = this.checked); this.form.submit();">
                            Pilih Semua ({{ count($summary['lines']) }} item)
                        </label>
                        <noscript><button type="submit" class="btn-shop btn-light">Simpan Pilihan</button></noscript>
                    </form>

                    @foreach ($summary['lines'] as $line)
                        @php
                            $variant = $line['variant'];
                            $product = $line['product'];
                            $vid = $line['variant_id'];
                            $checked = in_array($vid, $selectedIds, true);
                        @endphp
                        <div class="cart-row">
                            <input type="checkbox"
                                   class="cart-item-cb"
                                   name="selected_ids[]"
                                   form="select-items-form"
                                   value="{{ $vid }}"
                                   {{ $checked ? 'checked' : '' }}
                                   onchange="document.getElementById('select-items-form').submit();"
                                   style="margin-top: 0.35rem;">

                            <img src="{{ $product->cover_url ?? asset('images/placeholder-product.png') }}"
                                 alt="{{ $product->name }}"
                                 class="cart-thumb">

                            <div class="cart-meta">
                                <a href="{{ Route::has('products.show') ? route('products.show', $product->slug) : '#' }}" class="cart-title">
                                    {{ $product->name }}
                                </a>
                                <div class="cart-sub">
                                    Varian: <strong>{{ $variant->color }}</strong> · Ukuran: <strong>{{ $variant->size }}</strong> · SKU: {{ $variant->sku }}
                                </div>
                                <div class="cart-sub">
                                    Harga Satuan: <strong>Rp {{ number_format($line['unit_price'], 0, ',', '.') }}</strong>
                                    · Subtotal: <strong>Rp {{ number_format($line['line_subtotal'], 0, ',', '.') }}</strong>
                                </div>

                                @if (! empty($line['issues']))
                                    <div class="cart-issue">
                                        {{ implode(' · ', $line['issues']) }}
                                    </div>
                                @endif

                                <div class="cart-actions">
                                    <form method="POST" action="{{ route('cart.update', $vid) }}" style="display: inline-flex; gap: 0.4rem; align-items: center;">
                                        @csrf
                                        @method('PATCH')
                                        <label for="qty-{{ $vid }}" class="cart-sub" style="margin: 0;">Qty:</label>
                                        <input id="qty-{{ $vid }}" type="number" name="quantity" min="1" max="{{ max(1, (int) $variant->stock) }}" value="{{ $line['quantity'] }}" class="qty-input">
                                        <button type="submit" class="btn-shop btn-light" style="padding: 0.35rem 0.7rem;">Update</button>
                                    </form>

                                    @auth
                                        <form method="POST" action="{{ route('cart.wishlist', $vid) }}" style="display: inline;">
                                            @csrf
                                            <button type="submit" class="btn-shop btn-light" style="padding: 0.35rem 0.7rem;">Pindah ke Wishlist</button>
                                        </form>
                                    @endauth

                                    <form method="POST" action="{{ route('cart.remove', $vid) }}" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger-link">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <div class="shop-card">
                    <h2 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.85rem;">Ringkasan Pesanan</h2>

                    <div class="summary-line">
                        <span>Subtotal Item Terpilih</span>
                        <strong>Rp {{ number_format($summary['subtotal'], 0, ',', '.') }}</strong>
                    </div>

                    @if ($summary['voucher'])
                        <div class="summary-line" style="color: #047857;">
                            <span>Voucher ({{ $summary['voucher']->code }} · -{{ $summary['voucher']->discount_percent }}%)</span>
                            <strong>-Rp {{ number_format($summary['discount'], 0, ',', '.') }}</strong>
                        </div>
                        <form method="POST" action="{{ route('cart.voucher.remove') }}" style="margin-bottom: 0.75rem;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger-link">Lepas Voucher</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('cart.voucher.apply') }}" class="voucher-form">
                            @csrf
                            <input type="text" name="code" placeholder="Kode voucher" class="voucher-input" required>
                            <button type="submit" class="btn-shop btn-light">Pakai</button>
                        </form>
                    @endif

                    <div class="summary-total">
                        <span>Perkiraan Total</span>
                        <span>Rp {{ number_format($summary['total_after_discount'], 0, ',', '.') }}</span>
                    </div>

                    <div style="margin-top: 1.1rem;">
                        @auth
                            <a href="{{ route('checkout.index') }}" class="btn-shop btn-dark" style="width: 100%; padding: 0.75rem;">
                                Lanjut ke Checkout
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="btn-shop btn-dark" style="width: 100%; padding: 0.75rem;">
                                Login untuk Checkout
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
