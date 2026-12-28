@extends('layouts.app')

@section('title', 'Beranda')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/storefront.css') }}">
@endpush

@section('content')
@php
    /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
    $disk = \Illuminate\Support\Facades\Storage::disk('public');

    $campaignPath = \App\Models\StoreSetting::get('hero_campaign_image');
    $campaignUrl = $campaignPath && $disk->exists($campaignPath)
        ? $disk->url($campaignPath)
        : null;
    $isAdmin = auth()->check() && auth()->user()->isAdmin();
@endphp
<section class="hero container">
    <div class="hero-text">
        <p class="eyebrow">Koleksi 04</p>
        <h1>{{ $drop?->name ?? 'BELOVED' }}</h1>
        <p class="lead">{{ $drop?->description ?? 'Katun 450 GSM dengan potongan minimalis khas Indonesia.' }}</p>
        <div class="hero-actions">
            <a href="{{ route('catalog.index') }}" class="btn">Lihat koleksi</a>
            <a href="{{ route('archive.index') }}" class="eyebrow">Lihat arsip &rarr;</a>
        </div>
    </div>
    <div class="campaign-box">
        @if ($campaignUrl)
            <img src="{{ $campaignUrl }}" alt="Foto kampanye" class="campaign-img">
        @else
            <div class="hero-media ph">Foto kampanye</div>
        @endif

        @if ($isAdmin)
            <button type="button" class="campaign-edit" id="campaignEditBtn"
                    title="Ganti foto kampanye" aria-label="Ganti foto kampanye">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 20h9"/>
                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                </svg>
            </button>
        @endif
    </div>
</section>

@if ($isAdmin)
    <dialog id="campaignModal" class="campaign-modal" aria-labelledby="campaignModalTitle"
            data-open="{{ $errors->has('campaign_image') ? '1' : '0' }}">
        <form method="POST" action="{{ route('admin.campaign.update') }}" enctype="multipart/form-data" id="campaignForm">
            @csrf
            <p class="eyebrow">Admin // Hero Section</p>
            <h3 id="campaignModalTitle">Ganti foto kampanye</h3>

            <div class="campaign-preview ph" id="campaignPreviewBox">
                <img id="campaignPreviewImg" alt="Pratinjau foto kampanye"
                     @if ($campaignUrl) src="{{ $campaignUrl }}" @else style="display:none" @endif>
                <span id="campaignPreviewText" @if ($campaignUrl) style="display:none" @endif>Belum ada foto dipilih</span>
            </div>

            <div class="field">
                <label class="label" for="campaign_image">
                    <span>Pilih gambar</span><span>JPG, PNG, WebP, maks. 2 MB</span>
                </label>
                <input class="input" type="file" id="campaign_image" name="campaign_image"
                       accept="image/jpeg,image/png,image/webp">
                <div class="error" id="campaignClientError" style="display:none"></div>
                @error('campaign_image') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="campaign-modal-actions">
                <button type="button" class="btn btn-outline" id="campaignCancel">Batal</button>
                <button type="submit" class="btn" id="campaignSave" disabled>Simpan</button>
            </div>
        </form>
    </dialog>
@endif

<section class="facts">
    <div class="container grid grid-4">
        <div>
            <p class="eyebrow">Bahan</p><strong>100% katun tebal</strong>
            <p class="muted">Tidak mudah menyusut</p>
        </div>
        <div>
            <p class="eyebrow">Produksi</p><strong>Edisi terbatas</strong>
            <p class="muted">Tidak diproduksi ulang</p>
        </div>
        <div>
            <p class="eyebrow">Pengiriman</p><strong>Kirim dalam 24 jam</strong>
            <p class="muted">Paket terlacak &amp; aman</p>
        </div>
        <div>
            <p class="eyebrow">Garansi</p><strong>Tukar size 7 hari</strong>
            <p class="muted">Selama segel masih utuh</p>
        </div>
    </div>
</section>

<section class="container section">
    <p class="eyebrow">Katalog</p>
    <h2 class="section-title">Koleksi Season 04</h2>
    <p class="eyebrow" style="margin-top:4px">{{ $featured->count() }} produk</p>

    <div class="grid grid-4" style="margin-top:24px">
        @foreach ($featured as $product)
            @include('storefront._product-card', ['product' => $product])
        @endforeach
    </div>

    <p style="margin-top:24px"><a href="{{ route('catalog.index') }}" class="eyebrow">Buka semua katalog &rarr;</a></p>
</section>

<section class="philosophy">
    <div class="container">
        <p class="eyebrow">Filosofi Beloved</p>
        <blockquote>"Pakaian dengan proporsi tegas dan kualitas tekstil nusantara."</blockquote>
        <p>Dirancang dengan potongan presisi dan bahan katun pilihan dari Bandung.</p>
        <div class="grid grid-3 stats" style="margin-top:24px">
            <div><span class="big">450</span>
                <p class="eyebrow">Gramasi katun</p>
            </div>
            <div><span class="big">100%</span>
                <p class="eyebrow">Produksi lokal</p>
            </div>
            <div><span class="big">&le;150</span>
                <p class="eyebrow">Pcs per koleksi</p>
            </div>
        </div>
    </div>
</section>

@guest
<section class="container section">
    <div class="vault">
        <p class="eyebrow" style="color:#bbb">Akses member</p>
        <h2>Gabung member Beloved</h2>
        <p>Dapatkan akses lebih awal untuk setiap rilis baru.</p>
        <a href="{{ route('login') }}" class="btn" style="background:#fff;color:#000;border-color:#fff">Masuk / Daftar akun</a>
        <p class="eyebrow" style="color:#bbb">Daftar cepat dalam 2 menit</p>
    </div>
</section>
@endguest
@endsection

@push('scripts')
@if ($isAdmin)
<script>
(function () {
    var modal = document.getElementById('campaignModal');
    var openBtn = document.getElementById('campaignEditBtn');
    if (!modal || !openBtn) { return; }

    var form = document.getElementById('campaignForm');
    var input = document.getElementById('campaign_image');
    var img = document.getElementById('campaignPreviewImg');
    var text = document.getElementById('campaignPreviewText');
    var save = document.getElementById('campaignSave');
    var clientError = document.getElementById('campaignClientError');
    var originalSrc = img.getAttribute('src') || '';
    var objectUrl = null;
    var MAX = 2 * 1024 * 1024;
    var TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    function showPreview(src) {
        if (src) {
            img.src = src; img.style.display = 'block'; text.style.display = 'none';
        } else {
            img.removeAttribute('src'); img.style.display = 'none'; text.style.display = '';
        }
    }

    function releaseUrl() {
        if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
    }

    function fail(message) {
        clientError.textContent = message;
        clientError.style.display = 'block';
        save.disabled = true;
    }

    function reset() {
        releaseUrl();
        input.value = '';
        clientError.style.display = 'none';
        save.disabled = true;
        showPreview(originalSrc);
    }

    openBtn.addEventListener('click', function () { modal.showModal(); });
    document.getElementById('campaignCancel').addEventListener('click', function () { modal.close(); });
    modal.addEventListener('close', reset);
    modal.addEventListener('click', function (e) { if (e.target === modal) { modal.close(); } });

    input.addEventListener('change', function () {
        releaseUrl();
        clientError.style.display = 'none';

        var file = input.files[0];
        if (!file) { reset(); return; }

        if (TYPES.indexOf(file.type) === -1) { showPreview(originalSrc); return fail('Format harus JPG, PNG, atau WebP.'); }
        if (file.size > MAX) { showPreview(originalSrc); return fail('Ukuran file maksimal 2 MB.'); }

        objectUrl = URL.createObjectURL(file);
        showPreview(objectUrl);
        save.disabled = false;
    });

    form.addEventListener('submit', function () {
        save.disabled = true;
        save.textContent = 'Menyimpan...';
    });

    if (modal.dataset.open === '1') {
        modal.showModal();
    }
})();
</script>
@endif
@endpush