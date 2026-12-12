@extends('layouts.admin')
 
@section('title', 'Riwayat Stok')
@section('crumb', 'Gudang / Stok / Riwayat')
 
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush
 
@section('content')
<div class="page-head">
    <div>
        <h1>Riwayat stok</h1>
        <p class="muted">{{ $product->name }} / {{ $product->sku }}</p>
    </div>
    <a href="{{ route('admin.stock.index') }}" class="btn btn-outline">&larr; Stok gudang</a>
</div>
 
<div class="panel">
    <div class="chips" style="margin-bottom:14px">
        @foreach ($product->variants as $variant)
            <span class="chip">{{ $variant->size }} / {{ $variant->color }}: {{ $variant->stock }}</span>
        @endforeach
    </div>
 
    <table class="table">
        <tr><th>Waktu</th><th>Varian</th><th>Tipe</th><th>Jumlah</th><th>Alasan</th><th>Catatan</th><th>Oleh</th></tr>
        @forelse ($movements as $movement)
            <tr>
                <td>{{ $movement->created_at->translatedFormat('d M Y, H:i') }}</td>
                <td>{{ $movement->variant->size }} / {{ $movement->variant->color }}</td>
                <td><span class="badge {{ $movement->type === 'IN' ? 'badge-green' : 'badge-red' }}">{{ $movement->type }}</span></td>
                <td class="num">{{ $movement->quantity }}</td>
                <td>{{ $movement->reason }}</td>
                <td>{{ $movement->note ?? '-' }}</td>
                <td>{{ $movement->user?->name ?? 'Sistem' }}</td>
            </tr>
        @empty
            <tr><td colspan="7">Belum ada pergerakan stok.</td></tr>
        @endforelse
    </table>
</div>
 
{{ $movements->links() }}
@endsection
