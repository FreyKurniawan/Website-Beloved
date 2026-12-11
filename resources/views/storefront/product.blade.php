@extends('layouts.app')

@section('title', $product->name)

@push('styles')
<link rel="stylesheet" href="{{ asset('css/storefront.css') }}">
@endpush

@section('content')
<div class="container section">
    <p class="eyebrow">
        <a href="{{ route('catalog.index') }}">Katalog</a> /
        <a href="{{ route('catalog.index', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a> /
        {{ $product->name }}
    </p>

    <div class="pdp">
        <div>
            @if ($product->images->isNotEmpty())
            <img class="pdp-main" src="{{ $product->images->first()->url }}" alt="{{ $product->name }}">
            <div class="grid grid-4" style="gap:8px;margin-top:8px">
                @foreach ($product->images as $image)
                <img src="{{ $image->url }}" alt="{{ $image->caption }}">
                @endforeach
            </div>
            @else
            <div class="ph pdp-main">Foto produk belum diunggah</div>
            @endif
        </div>

        <div>
            @if ($product->gsm)<span class="badge">{{ $product->gsm }} GSM</span>@endif
            @if ($product->status !== 'live')
            <span class="badge badge-soft">{{ $product->status === 'locked' ? 'Alokasi terkunci' : 'Diarsipkan' }}</span>
            @endif

            <h1 style="font-size:40px;margin:10px 0">{{ $product->name }}</h1>

            @if ($average)
            <p class="eyebrow"><strong>{{ $average }} / 5.0</strong> ({{ $reviewCount }} ulasan)</p>
            @else
            <p class="eyebrow">Belum ada ulasan</p>
            @endif

            <div class="price-box">
                <span class="price-now num">@rupiah($product->final_price)</span>
                @if ($product->discount_percent > 0)
                <s class="muted num">@rupiah($product->price)</s>
                <span class="badge badge-red">Hemat {{ $product->discount_percent }}%</span>
                @endif
                <p class="eyebrow" style="margin-top:6px">Harga sudah termasuk PPN 11%</p>
            </div>

            <form method="POST" action="{{ Route::has('cart.add') ? route('cart.add') : '#' }}">
                @csrf

                @foreach ($variantsByColor as $color => $variants)
                <div class="field">
                    <div class="label"><span>Warna / ukuran</span><span>{{ $color }}</span></div>
                    <div class="size-grid">
                        @foreach ($variants as $variant)
                        <label class="size-opt {{ $variant->stock < 1 ? 'is-out' : '' }}">
                            <input type="radio" name="variant_id" value="{{ $variant->id }}"
                                {{ $variant->stock < 1 || ! $canBuy ? 'disabled' : '' }} required>
                            <span>{{ $variant->size }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
                @endforeach

                @if ($recommendedSize)
                <p class="note-box">Rekomendasi untuk Anda ({{ auth()->user()->height_cm }} cm): ukuran <strong>{{ $recommendedSize }}</strong></p>
                @endif

                <div class="field">
                    <label class="label" for="quantity">Jumlah</label>
                    <input class="input" type="number" id="quantity" name="quantity" value="1" min="1"
                        max="{{ $product->max_per_account ?? 5 }}" style="max-width:120px">
                </div>

                @if ($canBuy)
                <button class="btn btn-block" name="buy_now" value="0">Tambah ke keranjang &rarr;</button>
                <button class="btn btn-block btn-outline" name="buy_now" value="1" style="margin-top:8px">Beli sekarang</button>
                @else
                <button class="btn btn-block" type="button" disabled>
                    {{ $product->status === 'live' ? 'Stok habis' : 'Tidak tersedia untuk dibeli' }}
                </button>
                @endif
            </form>

            @auth
            <form method="POST" action="{{ route('wishlist.toggle', $product) }}" style="margin-top:8px">
                @csrf
                <button class="btn btn-block btn-soft">{{ $wishlisted ? 'Hapus dari wishlist' : 'Simpan ke wishlist' }}</button>
            </form>
            @endauth

            <ul class="perks">
                <li>Garansi tukar ukuran 7 hari</li>
                <li>Pembayaran aman: QRIS, Virtual Account, dan COD</li>
            </ul>
        </div>
    </div>

    <div class="details">
        <details open>
            <summary>01 // Manifesto desain</summary>
            <div class="grid grid-2">
                <p>{{ $product->description }}</p>
                <table class="table">
                    <tr>
                        <th>SKU</th>
                        <td>{{ $product->sku }}</td>
                    </tr>
                    <tr>
                        <th>Bahan</th>
                        <td>{{ $product->material ?? '-' }}</td>
                    </tr>
                    @if ($product->drop)<tr>
                        <th>Koleksi</th>
                        <td>{{ $product->drop->name }}</td>
                    </tr>@endif
                    @if ($product->edition_no)<tr>
                        <th>Edisi</th>
                        <td>No. {{ str_pad($product->edition_no, 2, '0', STR_PAD_LEFT) }}</td>
                    </tr>@endif
                </table>
            </div>
        </details>

        <details>
            <summary>02 // Panduan ukuran (cm, lingkar dada)</summary>
            <table class="table">
                <tr>
                    <th>Ukuran</th>
                    <th>S</th>
                    <th>M</th>
                    <th>L</th>
                    <th>XL</th>
                    <th>XXL</th>
                </tr>
                <tr>
                    <td>Dada</td>
                    <td>56</td>
                    <td>60</td>
                    <td>64</td>
                    <td>68</td>
                    <td>72</td>
                </tr>
            </table>
        </details>

        <details>
            <summary>03 // Material &amp; perawatan</summary>
            <p>Cuci terbalik dengan air dingin, jangan diperas, dan jemur di tempat teduh. Hindari pemutih agar efek wash tetap terjaga.</p>
        </details>
    </div>

    @if ($related->isNotEmpty())
    <p class="eyebrow" style="margin-top:48px">Curated pairing</p>
    <h2 class="section-title">Padu padan // Complete the look</h2>
    <div class="grid grid-3" style="margin-top:20px">
        @foreach ($related as $item)
        @include('storefront._product-card', ['product' => $item])
        @endforeach
    </div>
    @endif

    <div class="reviews">
        <div class="card">
            <p class="eyebrow">Ulasan pembeli</p>
            <p class="big">{{ $average ?? '-' }}</p>
            @foreach ($distribution as $star => $share)
            <div class="bar-row"><span>{{ $star }}</span>
                <div class="bar"><i @style(['width: ' . $share . '%'])></i></div><span>{{ $share }}%</span>
            </div>
            @endforeach
        </div>
        <div>
            @forelse ($product->reviews as $review)
            <div class="card" style="margin-bottom:12px">
                <p><strong>{{ $review->user->name }}</strong>
                    <span class="badge badge-soft">Verified buyer @if($review->size_bought)// Size {{ $review->size_bought }}@endif</span>
                </p>
                <p style="margin-top:8px">"{{ $review->body }}"</p>
                @if ($review->fit)
                <p class="eyebrow" style="margin-top:6px">Kesesuaian ukuran: {{ \App\Models\Review::FIT_LABELS[$review->fit] }}</p>
                @endif
                @if ($review->highlights)
                <div class="chips" style="margin-top:6px">
                    @foreach ($review->highlights as $highlight)
                    <span class="chip">{{ $highlight }}</span>
                    @endforeach
                </div>
                @endif
                @if ($review->photo_url)
                <img src="{{ $review->photo_url }}" alt="Foto ulasan" style="max-width:160px;margin-top:8px">
                @endif
            </div>
            @empty
            <div class="card">Belum ada ulasan untuk produk ini.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection