@extends('layouts.admin')
 
@section('title', 'Pelanggan')
@section('crumb', 'Pelanggan')
 
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush
 
@section('content')
<div class="page-head">
    <div>
        <h1>Daftar pelanggan</h1>
        <p class="muted">Daftar pembeli dan riwayat belanja.</p>
    </div>
</div>
 
<div class="stat-grid">
    <div class="stat"><p class="eyebrow">Total pelanggan</p><p class="value">{{ $total }}</p></div>
    <div class="stat"><p class="eyebrow">Member Prioritas (Tier II)</p><p class="value">{{ $tier2 }}</p></div>
    <div class="stat"><p class="eyebrow">Member VIP (Tier III)</p><p class="value">{{ $tier3 }}</p></div>
    <div class="stat"><p class="eyebrow">Rata-rata belanja</p><p class="value num">@rupiah($average)</p></div>
</div>
 
<form method="GET" class="filters-bar">
    <input class="input" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama, email, kota, atau ID member">
    <select class="select" name="tier">
        <option value="">Semua tier</option>
        @foreach ([3 => 'Tier III', 2 => 'Tier II', 1 => 'Tier I'] as $value => $label)
            <option value="{{ $value }}" @selected(($filters['tier'] ?? '') == $value)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="btn">Terapkan</button>
    <a href="{{ route('admin.customers.index') }}" class="btn btn-outline">Reset</a>
</form>
 
<table class="table">
    <tr><th>Pelanggan</th><th>Kota</th><th>Level</th><th>Ukuran</th><th>Total order</th><th>Total belanja</th><th></th></tr>
    @forelse ($customers as $customer)
        <tr>
            <td><strong>{{ $customer->name }}</strong><br><small class="eyebrow">{{ $customer->email }} / {{ $customer->member_code }}</small></td>
            <td>{{ $customer->city }}</td>
            <td><span class="badge {{ $customer->tier >= 2 ? 'badge-red' : 'badge-soft' }}">{{ $customer->tier_label }}</span><br><small class="eyebrow">{{ $customer->tier_name }}</small></td>
            <td>@if ($customer->height_cm) {{ $customer->height_cm }} cm / {{ $customer->weight_kg }} kg {{ $customer->favorite_size ? '(' . $customer->favorite_size . ')' : '' }} @else - @endif</td>
            <td>{{ $customer->orders_count }} order</td>
            <td class="num">@rupiah($customer->spent ?? 0)</td>
            <td><a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-sm btn-soft">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="7">Tidak ada pelanggan yang cocok.</td></tr>
    @endforelse
</table>
 
{{ $customers->links() }}
@endsection

