@extends('layouts.admin')

@section('title', $product->exists ? 'Ubah Produk' : 'Tambah Produk')
@section('crumb', 'Katalog / Produk / ' . ($product->exists ? 'Ubah' : 'Input SKU baru'))

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('content')
<form method="POST" enctype="multipart/form-data"
    action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
    @csrf
    @if ($product->exists) @method('PUT') @endif

    <div class="page-head">
        <div>
            <h1>{{ $product->exists ? 'Ubah produk' : 'Tambah produk baru' }}</h1>
            <p class="muted">Isi detail produk, stok ukuran, foto, dan harga untuk menambahkan produk ke katalog.</p>
        </div>
        <div class="actions">
            <a href="{{ route('admin.products.index') }}" class="btn btn-outline">Batal</a>
            @if ($product->exists)
            <button class="btn">Simpan perubahan</button>
            @else
            <button class="btn btn-soft" name="intent" value="draft">Simpan draf</button>
            <button class="btn" name="intent" value="publish">Simpan &amp; terbitkan</button>
            @endif
        </div>
    </div>

    @if ($errors->any())
    <div class="alert alert-error">Periksa kembali isian yang bertanda merah di bawah.</div>
    @endif

    <div class="form-grid">
        <div>
            <section class="panel">
                <h3>Informasi produk</h3>
                <div class="field">
                    <label class="label" for="name">Nama produk</label>
                    <input class="input" id="name" name="name" value="{{ old('name', $product->name) }}">
                    @error('name') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="grid grid-2" style="gap:12px">
                    <div class="field">
                        <label class="label" for="sku">Kode SKU</label>
                        <input class="input" id="sku" name="sku" value="{{ old('sku', $product->sku) }}" placeholder="BLVD-HD-05-RAW">
                        @error('sku') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="category_id">Kategori</label>
                        <select class="select" id="category_id" name="category_id">
                            @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="field">
                    <label class="label" for="drop_id">Koleksi / drop</label>
                    <select class="select" id="drop_id" name="drop_id">
                        <option value="">Tanpa koleksi</option>
                        @foreach ($drops as $drop)
                        <option value="{{ $drop->id }}" @selected(old('drop_id', $product->drop_id) == $drop->id)>{{ $drop->name }} ({{ $drop->status }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="label" for="description">Deskripsi produk</label>
                    <textarea class="textarea" id="description" name="description">{{ old('description', $product->description) }}</textarea>
                </div>
            </section>

            <section class="panel">
                <h3>Material &amp; produksi</h3>
                <div class="grid grid-2" style="gap:12px">
                    <div class="field">
                        <label class="label" for="material">Bahan</label>
                        <input class="input" id="material" name="material" value="{{ old('material', $product->material) }}">
                    </div>
                    <div class="field">
                        <label class="label" for="gsm">Gramasi (GSM)</label>
                        <input class="input" type="number" id="gsm" name="gsm" value="{{ old('gsm', $product->gsm) }}">
                        @error('gsm') <div class="error">{{ $message }}</div> @enderror
                    </div>
                </div>
            </section>

            @unless ($product->exists)
            <section class="panel">
                <h3>Ukuran &amp; stok <span class="badge" id="total-stock-badge" style="margin-left:8px">0 pcs</span></h3>
                <div class="field">
                    <label class="label" for="color">Warna</label>
                    <input class="input" id="color" name="color" value="{{ old('color') }}" placeholder="Contoh: Acid Raw">
                    @error('color') <div class="error">{{ $message }}</div> @enderror
                </div>
                <p class="label">Stok per ukuran (kosongkan ukuran yang tidak dijual)</p>
                <div class="grid grid-4" style="gap:10px">
                    @foreach ($sizes as $size)
                    <div>
                        <label class="eyebrow" for="stock-{{ $size }}">{{ $size }}</label>
                        <input class="input stock-input" type="number" min="0" id="stock-{{ $size }}" name="stock[{{ $size }}]" value="{{ old('stock.' . $size) }}">
                    </div>
                    @endforeach
                </div>
                @error('stock') <div class="error">{{ $message }}</div> @enderror
            </section>
            @endunless
        </div>

        <div>
            <section class="panel">

                <div class="foto-head">
                    <div>
                        <h3>Foto produk</h3>
                        <p class="foto-sub">File harus JPG atau PNG</p>
                    </div>
                    <div class="foto-add">
                        <button type="button" class="foto-btn" id="fotoAddBtn">Choose files</button>
                        <p class="eyebrow">Menambahkan foto lain</p>
                    </div>
                </div>

                @if ($product->exists && $product->images->isNotEmpty())
                    <p class="eyebrow">Foto terpasang ({{ $product->images->count() }})</p>
                    <div class="chips" style="margin:8px 0 14px">
                        @foreach ($product->images as $image)
                            <div style="text-align:center">
                                <img class="thumb" src="{{ $image->url }}" alt="">
                                <div class="eyebrow">{{ $image->caption }}</div>
                                <button type="submit" form="hapus-foto-{{ $image->id }}" class="btn btn-outline"
                                    onclick="return confirm('Hapus foto ini?')">Hapus</button>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="foto-grid">
                    @foreach (['foto_utama' => 'Utama', 'foto_belakang' => 'Belakang', 'foto_depan' => 'Depan', 'foto_detail' => 'Detail'] as $field => $label)
                        <div class="foto-slot">
                            <div class="foto-info">
                                <p class="foto-label">{{ $label }}</p>
                                <label class="foto-btn">Choose files
                                    <input type="file" class="foto-file" name="{{ $field }}" accept="image/jpeg,image/png">
                                </label>
                                <button type="button" class="foto-del">Hapus</button>
                            </div>
                            <img class="foto-thumb" alt="">
                            <div class="error foto-err">@error($field){{ $message }}@enderror</div>
                        </div>
                    @endforeach
                </div>

                <div class="foto-grid foto-extra" id="fotoExtra"></div>
                @error('foto_tambahan') <div class="error">{{ $message }}</div> @enderror
                @error('foto_tambahan.*') <div class="error">{{ $message }}</div> @enderror

                <template id="fotoTemplate">
                    <div class="foto-slot" data-extra>
                        <div class="foto-info">
                            <p class="foto-label">Tambahan</p>
                            <label class="foto-btn">Choose files
                                <input type="file" class="foto-file" name="foto_tambahan[]" accept="image/jpeg,image/png">
                            </label>
                            <button type="button" class="foto-del">Hapus</button>
                        </div>
                        <img class="foto-thumb" alt="">
                        <div class="error foto-err"></div>
                    </div>
                </template>
            </section>  

                        <section class="panel">
                <h3>Harga &amp; laba</h3>
                <div class="field">
                    <label class="label" for="price">Harga jual (Rp)</label>
                    <input class="input" type="number" min="0" id="price" name="price" value="{{ old('price', $product->price) }}">
                    @error('price') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label class="label" for="cost_price">Modal / biaya buat (Rp)</label>
                    <input class="input" type="number" min="0" id="cost_price" name="cost_price" value="{{ old('cost_price', $product->cost_price) }}">
                </div>
                <div class="field">
                    <label class="label" for="discount_percent">Diskon produk (%)</label>
                    <input class="input" type="number" min="0" max="90" id="discount_percent" name="discount_percent" value="{{ old('discount_percent', $product->discount_percent) }}">
                    @error('discount_percent') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="margin-box" data-existing-stock="{{ $product->exists ? $product->total_stock : '' }}">
                    <p class="eyebrow">Harga setelah diskon</p>
                    <p class="value num" id="final-price">-</p>
                    <p class="eyebrow">Perkiraan laba</p>
                    <p class="value num" id="margin">-</p>
                <div class="kv-row"><span>Laba / pcs</span><strong class="num" id="profit-unit">-</strong></div>
                <div class="kv-row"><span>Est. omzet batch</span><strong class="num" id="revenue-est">-</strong></div>
                </div>
            </section>

            <section class="panel">
                <h3>Aturan rilis</h3>
                @if ($product->exists)
                <div class="field">
                    <label class="label" for="status">Status</label>
                    <select class="select" id="status" name="status">
                        @foreach (['draft' => 'Draf (belum tampil)', 'live' => 'Aktif (dijual)', 'locked' => 'Locked (alokasi pre-order)', 'archived' => 'Diarsipkan'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $product->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @else
                <p class="eyebrow" style="margin-bottom:12px">Status ditentukan oleh tombol Simpan draf atau Simpan &amp; terbitkan.</p>
                @endif

                <p class="label">Batas pembelian per akun</p>
                <div class="chips-select" style="margin-bottom:14px">
                    @foreach (['1' => 'Maks 1', '2' => 'Maks 2', '' => 'Bebas'] as $value => $label)
                    <label class="choice small">
                        <input type="radio" name="max_per_account" value="{{ $value }}" {{ (string) old('max_per_account', $product->max_per_account ?? '') === (string) $value ? 'checked' : '' }}>
                        <span>{{ $label }}</span>
                    </label>
                    @endforeach
                </div>

                <div class="grid grid-2" style="gap:12px">
                    <div class="field">
                        <label class="label" for="edition_no">No. edisi</label>
                        <input class="input" type="number" min="1" id="edition_no" name="edition_no" value="{{ old('edition_no', $product->edition_no) }}">
                    </div>
                    <div class="field">
                        <label class="label" for="release_at">Jadwal rilis</label>
                        <input class="input" type="datetime-local" id="release_at" name="release_at"
                            value="{{ old('release_at', $product->release_at?->format('Y-m-d\TH:i')) }}">
                    </div>
                </div>
            </section>
        </div>
    </div>
</form>

@if ($product->exists)
@foreach ($product->images as $image)
<form id="hapus-foto-{{ $image->id }}" method="POST"
    action="{{ route('admin.products.images.destroy', [$product, $image]) }}">
    @csrf
    @method('DELETE')
</form>
@endforeach
@endif
@endsection

@push('scripts')
<script>
    (function() {
        var price = document.getElementById('price');
        var cost = document.getElementById('cost_price');
        var disc = document.getElementById('discount_percent');
        var box = document.querySelector('.margin-box');
        var stockInputs = [].slice.call(document.querySelectorAll('.stock-input'));
        var badge = document.getElementById('total-stock-badge');

        function rp(n) {
            return 'Rp ' + n.toLocaleString('id-ID');
        }

        function totalStock() {
            if (stockInputs.length === 0) {
                return parseInt(box.dataset.existingStock, 10) || 0;
            }
            return stockInputs.reduce(function(sum, el) {
                return sum + (parseInt(el.value, 10) || 0);
            }, 0);
        }

        function update() {
            var p = parseInt(price.value, 10) || 0;
            var c = parseInt(cost.value, 10) || 0;
            var d = parseInt(disc.value, 10) || 0;
            var f = Math.round(p * (100 - d) / 100);
            var stock = totalStock();

            document.getElementById('final-price').textContent = rp(f);
            document.getElementById('margin').textContent = f > 0 ? (((f - c) / f) * 100).toFixed(1) + '%' : '-';
            document.getElementById('profit-unit').textContent = rp(f - c);
            document.getElementById('revenue-est').textContent = rp(f * stock);
            if (badge) {
                badge.textContent = stock + ' pcs';
            }
        }

        [price, cost, disc].concat(stockInputs).forEach(function(el) {
            el.addEventListener('input', update);
        });
        update();
    })();
</script>
<script>
(function () {
    var MAX_EXTRA = 6;
    var MAX_SIZE = 5 * 1024 * 1024;
    var TYPES = ['image/jpeg', 'image/png'];

    var grid = document.querySelector('.foto-grid');
    var extra = document.getElementById('fotoExtra');
    var tpl = document.getElementById('fotoTemplate');
    var addBtn = document.getElementById('fotoAddBtn');
    if (!grid || !extra || !tpl || !addBtn) { return; }

    function renumber() {
        var slots = extra.querySelectorAll('.foto-slot');
        [].forEach.call(slots, function (s, i) {
            s.querySelector('.foto-label').textContent = 'Tambahan ' + (i + 1);
        });
        addBtn.disabled = slots.length >= MAX_EXTRA;
    }

    function setup(slot) {
        var input = slot.querySelector('.foto-file');
        var thumb = slot.querySelector('.foto-thumb');
        var err = slot.querySelector('.foto-err');
        var del = slot.querySelector('.foto-del');
        var url = null;

        function release() {
            if (url) { URL.revokeObjectURL(url); url = null; }
        }

        function clear() {
            release();
            input.value = '';
            thumb.removeAttribute('src');
            slot.classList.remove('is-filled');
        }

        input.addEventListener('change', function () {
            err.textContent = '';
            var file = input.files[0];

            if (!file) { clear(); return; }
            if (TYPES.indexOf(file.type) === -1) { clear(); err.textContent = 'Format harus JPG atau PNG.'; return; }
            if (file.size > MAX_SIZE) { clear(); err.textContent = 'Ukuran foto maksimal 5 MB.'; return; }

            release();
            url = URL.createObjectURL(file);
            thumb.src = url;
            slot.classList.add('is-filled');
        });

        del.addEventListener('click', function () {
            err.textContent = '';
            if (slot.hasAttribute('data-extra')) {
                release();
                slot.remove();
                renumber();
            } else {
                clear();
            }
        });
    }

    addBtn.addEventListener('click', function () {
        if (extra.children.length >= MAX_EXTRA) { return; }
        var slot = tpl.content.firstElementChild.cloneNode(true);
        extra.appendChild(slot);
        setup(slot);
        renumber();
    });

    [].forEach.call(grid.querySelectorAll('.foto-slot'), setup);
})();
</script>
@endpush