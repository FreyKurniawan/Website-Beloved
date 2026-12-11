@php($stock = $product->total_stock)

<article class="pcard">
    <a href="{{ route('products.show', $product) }}" class="pcard-media">
        @if ($product->cover_url)
            <img src="{{ $product->cover_url }}" alt="{{ $product->name }}">
        @else
            <div class="ph">{{ $product->name }}</div>
        @endif

        <div class="pcard-badges">
            @if ($product->discount_percent > 0)
                <span class="badge badge-red">Diskon {{ $product->discount_percent }}%</span>
            @endif
            @if ($product->gsm)
                <span class="badge">{{ $product->gsm }} GSM</span>
            @endif
            @if ($stock === 0)
                <span class="badge badge-soft">Habis</span>
            @elseif ($stock < \App\Models\Product::LOW_STOCK)
                <span class="badge badge-red">Sisa {{ $stock }} pcs</span>
            @endif
        </div>
    </a>

    <div class="pcard-body">
        <p class="eyebrow">
            @if ($product->edition_no) Edition No. {{ str_pad($product->edition_no, 2, '0', STR_PAD_LEFT) }} // @endif
            {{ $product->category->name }}
        </p>
        <h3><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></h3>

        <p class="price num">
            @if ($product->discount_percent > 0)
                <span class="text-red">@rupiah($product->final_price)</span>
                <s class="muted">@rupiah($product->price)</s>
            @else
                @rupiah($product->price)
            @endif
        </p>

        <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-block">Lihat detail</a>
    </div>
</article>
