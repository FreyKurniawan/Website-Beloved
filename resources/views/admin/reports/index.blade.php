@extends('layouts.admin')
 
@section('title', 'Laporan Penjualan')
@section('crumb', 'Laporan / Penjualan')
 
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush
 
@section('content')
<div class="page-head">
    <div>
        <h1>Laporan penjualan &amp; tren</h1>
        <p class="muted">Ringkasan produk terlaris, tren bahan, dan kebutuhan kain.</p>
    </div>
    <div class="tabs" style="grid-template-columns:repeat(3,auto);margin:0">
        @foreach ([3 => '3 bulan', 6 => '6 bulan', 12 => '12 bulan'] as $value => $label)
            <a href="{{ route('admin.reports.index', ['bulan' => $value]) }}" class="{{ $months === $value ? 'is-active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>
</div>
 
<div class="stat-grid">
    <div class="stat"><p class="eyebrow">Pendapatan</p><p class="value num">@rupiah($totalRevenue)</p><p class="eyebrow">{{ $totalOrders }} pesanan / {{ $soldQty }} item</p></div>
    <div class="stat"><p class="eyebrow">Estimasi laba kotor</p><p class="value num">@rupiah($profit)</p></div>
    <div class="stat"><p class="eyebrow">Model aktif</p><p class="value">{{ $activeModels }}</p><p class="eyebrow">produk berstatus aktif</p></div>
    <div class="stat"><p class="eyebrow">Kepuasan pembeli</p><p class="value">{{ $avgRating ?: '-' }}<small>/5</small></p><p class="eyebrow">{{ $reviewCount }} ulasan</p></div>
</div>
 
<div class="panel">
    <div class="panel-head"><h3>Grafik pendapatan per bulan</h3></div>
    <svg class="chart" viewBox="0 0 640 250" role="img" aria-label="Grafik pendapatan per bulan">
        <line x1="28" y1="192" x2="612" y2="192" stroke="#ddd"/>
        <polyline points="{{ $polyline }}" fill="none" stroke="#121314" stroke-width="2.5"/>
        @foreach ($points as $point)
            <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4" fill="#121314"/>
            <text x="{{ $point['x'] }}" y="215" font-size="11" text-anchor="middle" fill="#6b6b6b">{{ $point['label'] }}</text>
            <text x="{{ $point['x'] }}" y="{{ $point['y'] - 9 }}" font-size="10" text-anchor="middle" fill="#121314">{{ number_format($point['revenue'] / 1000000, 1, ',', '.') }}jt</text>
        @endforeach
    </svg>
</div>
 
<div class="panel">
    <div class="panel-head"><h3>Grafik minat bahan</h3><span class="eyebrow">Data contoh / 12 bulan</span></div>
 
    @if (count($trendSeries))
        <div class="trend-legend">
            @foreach ($trendSeries as $line)
                <span><i style="background:{{ $line['color'] }}"></i>{{ $line['name'] }} <strong>{{ $line['growth'] >= 0 ? '+' : '' }}{{ $line['growth'] }}%</strong></span>
            @endforeach
        </div>
        <svg class="chart" viewBox="0 0 640 250" role="img" aria-label="Grafik minat bahan">
            <line x1="28" y1="192" x2="612" y2="192" stroke="#ddd"/>
            @foreach ($trendSeries as $line)
                <polyline points="{{ $line['points'] }}" fill="none" stroke="{{ $line['color'] }}" stroke-width="2.5"
                          @if ($line['dash']) stroke-dasharray="6 5" @endif/>
            @endforeach
            @foreach ($trendLabels as $k => $label)
                @if ($k % 2 === 0)
                    <text x="{{ 28 + $k * (640 - 56) / max(1, count($trendLabels) - 1) }}" y="215" font-size="11" text-anchor="middle" fill="#6b6b6b">{{ $label }}</text>
                @endif
            @endforeach
        </svg>
    @else
        <p class="muted">Belum ada data tren bahan. Jalankan MaterialSeeder.</p>
    @endif
</div>
 
<div class="panel">
    <div class="panel-head"><h3>Kebutuhan bahan kain</h3><span class="eyebrow">Estimasi stok bahan</span></div>
    @foreach ($materials as $i => $material)
        <div class="mat-row">
            <span class="rank">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
            <div style="flex:1">
                <strong>{{ $material->name }}</strong>
                <p class="eyebrow">{{ $material->spec }}</p>
                <div class="mat-meta">
                    <span><small class="eyebrow">Kebutuhan</small><br><strong class="num">{{ number_format($material->demand_meters, 0, ',', '.') }} Mtr</strong></span>
                    <span><small class="eyebrow">Prioritas</small><br>
                        <strong class="{{ $material->priority === 'sedang' ? '' : 'text-red' }}">{{ strtoupper($material->priority) }} {{ $material->priority_note }}</strong></span>
                    <span><small class="eyebrow">Estimasi restock</small><br><strong>{{ $material->restock_days }} hari</strong></span>
                </div>
                <p style="margin-top:8px"><span class="eyebrow">Saran</span> {{ $material->advice }}</p>
            </div>
            <div>
                @if ($material->priority === 'sedang')
                    <a href="{{ route('admin.stock.index') }}" class="btn btn-sm btn-outline">Cek stok</a>
                @elseif ($material->ordered_at)
                    <span class="badge badge-green">Dipesan {{ $material->ordered_at->translatedFormat('d M') }}</span>
                @else
                    <form method="POST" action="{{ route('admin.materials.order', $material) }}">
                        @csrf
                        <button class="btn btn-sm">Pesan bahan</button>
                    </form>
                @endif
            </div>
        </div>
    @endforeach
</div>
 
<div class="split">
    <div class="panel">
        <div class="panel-head"><h3>Produk paling diminati</h3></div>
        @forelse ($top as $i => $item)
            @php($share = $soldQty > 0 ? round($item->qty / $soldQty * 100) : 0)
            @php($ret = (int) ($returned[$item->product_id] ?? 0))
            <div class="rank-row">
                <span class="rank">#{{ $i + 1 }}</span>
                <div style="flex:1">
                    <strong>{{ $item->name }}</strong>
                    <div class="stockbar"><i style="width:{{ $share }}%"></i></div>
                    <small class="eyebrow">Permintaan pasar {{ $share }}% / {{ $item->qty }} pcs / @rupiah($item->revenue) / tingkat retur {{ $ret > 0 ? round($ret / ($item->qty + $ret) * 100, 1) : 0 }}%</small>
                </div>
            </div>
        @empty
            <p class="muted">Belum ada data penjualan pada periode ini.</p>
        @endforelse
    </div>
 
    <div class="panel">
        <div class="panel-head"><h3>Penjualan per kategori</h3></div>
        <table class="table">
            <tr><th>Kategori</th><th>Pendapatan</th><th>Porsi</th></tr>
            @foreach ($byCategory as $row)
                <tr>
                    <td>{{ $row->name }}</td>
                    <td class="num">@rupiah($row->revenue)</td>
                    <td>{{ round($row->revenue / $categoryTotal * 100) }}%</td>
                </tr>
            @endforeach
        </table>
    </div>
</div>
@endsection
