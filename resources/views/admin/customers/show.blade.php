@extends('layouts.admin')
 
@section('title', $customer->name)
@section('crumb', 'Pelanggan / ' . $customer->name)
 
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush
 
@section('content')
<div class="page-head">
    <div>
        <h1>{{ $customer->name }}</h1>
        <p class="muted">{{ $customer->email }} / {{ $customer->phone }} / {{ $customer->member_code }}</p>
    </div>
    <a href="{{ route('admin.customers.index') }}" class="btn btn-outline">&larr; Daftar pelanggan</a>
</div>
 
<div class="split">
    <section class="panel">
        <h3>10 pesanan terakhir</h3>
        <table class="table">
            <tr><th>Order</th><th>Item</th><th>Total</th><th>Status</th></tr>
            @forelse ($orders as $order)
                <tr>
                    <td><a href="{{ route('admin.orders.show', $order) }}"><strong>#{{ $order->order_number }}</strong></a><br><small class="eyebrow">{{ $order->created_at->translatedFormat('d M Y') }}</small></td>
                    <td>{{ $order->items->pluck('product_name')->take(2)->join(', ') }}</td>
                    <td class="num">@rupiah($order->total)</td>
                    <td><span class="badge badge-soft">{{ $order->status_label }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4">Belum ada pesanan.</td></tr>
            @endforelse
        </table>
    </section>
 
    <div>
        <section class="panel">
            <h3>Tier keanggotaan</h3>
            <p style="margin-bottom:12px">Saat ini: <span class="badge">{{ $customer->tier_label }}</span> {{ $customer->tier_name }}</p>
            <form method="POST" action="{{ route('admin.customers.tier', $customer) }}">
                @csrf @method('PATCH')
                <div class="field">
                    <select class="select" name="tier">
                        @foreach ([1 => 'Tier I (Member)', 2 => 'Tier II (Member Prioritas)', 3 => 'Tier III (Member VIP)'] as $value => $label)
                            <option value="{{ $value }}" @selected($customer->tier == $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-block">Simpan tier</button>
            </form>
        </section>
 
        <section class="panel">
            <h3>Profil &amp; alamat</h3>
            <p>Tinggi / berat: {{ $customer->height_cm ? $customer->height_cm . ' cm / ' . $customer->weight_kg . ' kg' : '-' }}</p>
            @foreach ($customer->addresses as $address)
                <p style="margin-top:8px"><strong>{{ $address->label }}</strong> {{ $address->is_primary ? '(utama)' : '' }}<br>{{ $address->address_line }}, {{ $address->city }}</p>
            @endforeach
        </section>
    </div>
</div>
@endsection
