@extends('layouts.app')

@section('title', 'Rilis Terbaru')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/storefront.css') }}">
@endpush

@section('content')
<section class="container section">
    @if ($upcoming)
        <p class="eyebrow text-red">Rilis mendatang // {{ $upcoming->name }}</p>
        <h1 class="hero-title">{{ $upcoming->name }}</h1>
        <p class="lead">{{ $upcoming->description }}</p>

        <div class="countdown" data-release="{{ $upcoming->release_at->toIso8601String() }}">
            <p class="eyebrow" style="color:#bbb">Menuju launch publik
                <span class="text-red" style="float:right">{{ $totalSlots - $slotsLeft }} / {{ $totalSlots }} slot RSVP terisi</span></p>
            <div class="count-row">
                <div><b data-u="d">00</b><span>Hari</span></div>
                <div><b data-u="h">00</b><span>Jam</span></div>
                <div><b data-u="m">00</b><span>Menit</span></div>
                <div><b data-u="s">00</b><span>Detik</span></div>
            </div>
        </div>

        @auth
            @if ($alreadyReserved)
                <span class="badge badge-green">Slot Anda sudah direservasi</span>
            @elseif ($slotsLeft > 0)
                <form method="POST" action="{{ route('drops.reserve', $upcoming) }}">
                    @csrf
                    <button class="btn btn-red">Reservasi slot pre-order</button>
                </form>
            @else
                <span class="badge badge-soft">Slot penuh</span>
            @endif
        @else
            <a href="{{ route('login') }}" class="btn btn-red">Masuk untuk reservasi slot</a>
        @endauth

        @if ($preview->isNotEmpty())
            <div class="grid grid-4" style="margin-top:32px">
                @foreach ($preview as $product)
                    @include('storefront._product-card', ['product' => $product])
                @endforeach
            </div>
        @endif
    @else
        <h1 class="hero-title">Belum ada rilis mendatang</h1>
    @endif
</section>

<section class="container section">
    <p class="eyebrow">Drop schedule</p>
    <h2 class="section-title">Jadwal rilis &amp; alokasi</h2>

    <div class="grid grid-3" style="margin-top:20px">
        @foreach ($schedule as $drop)
            <div class="card schedule {{ $drop->status === 'upcoming' ? 'is-upcoming' : '' }}">
                <div style="display:flex;justify-content:space-between">
                    <span class="badge {{ $drop->status === 'live' ? '' : 'badge-red' }}">{{ $drop->status === 'live' ? 'Live sekarang' : 'Segera hadir' }}</span>
                    <span class="eyebrow">{{ $drop->batch_code }}</span>
                </div>
                <h3 style="margin:12px 0 6px">{{ $drop->name }}</h3>
                <p class="eyebrow">
                    {{ $drop->release_at ? $drop->release_at->translatedFormat('d M Y, H:i') . ' WIB' : 'Jadwal menyusul' }}
                </p>
            </div>
        @endforeach
    </div>
</section>

<section class="container section">
    <p class="eyebrow">Ready to dispatch</p>
    <h2 class="section-title">Rilisan aktif</h2>
    <div class="grid grid-4" style="margin-top:20px">
        @foreach ($liveProducts as $product)
            @include('storefront._product-card', ['product' => $product])
        @endforeach
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    var el = document.querySelector('.countdown');
    if (!el) { return; }
    var target = new Date(el.dataset.release).getTime();

    function pad(n) { return String(n).padStart(2, '0'); }

    function tick() {
        var s = Math.max(0, Math.floor((target - Date.now()) / 1000));
        var d = Math.floor(s / 86400); s %= 86400;
        var h = Math.floor(s / 3600);  s %= 3600;
        var m = Math.floor(s / 60);
        el.querySelector('[data-u=d]').textContent = pad(d);
        el.querySelector('[data-u=h]').textContent = pad(h);
        el.querySelector('[data-u=m]').textContent = pad(m);
        el.querySelector('[data-u=s]').textContent = pad(s % 60);
    }

    tick();
    setInterval(tick, 1000);
})();
</script>
@endpush
