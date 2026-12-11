@extends('layouts.app')

@section('title', 'Alamat Saya')

@section('content')
<div class="container section" style="padding-top:40px">
    <p class="eyebrow">Akun saya</p>
    <h1 style="font-size:44px">Alamat saya</h1>
    <p class="muted" style="margin-top:6px">Kelola semua alamat pengiriman Anda.</p>

    <a href="{{ route('addresses.create') }}" class="btn" style="margin:18px 0">+ Tambah alamat</a>

    @forelse ($addresses as $address)
        <div class="account-card" style="margin-bottom:14px">
            <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap">
                <div>
                    <strong>{{ $address->label }}</strong>
                    @if ($address->is_primary)
                        <span class="badge">Utama</span>
                    @endif
                    <p style="margin-top:6px">{{ $address->recipient_name }} &middot; {{ $address->phone }}</p>
                    <p class="muted">{{ $address->address_line }}, {{ $address->city }} {{ $address->postal_code }}</p>
                    @if ($address->courier_note)
                        <p class="muted">Catatan kurir: {{ $address->courier_note }}</p>
                    @endif
                </div>
                <div class="account-actions" style="display:flex;gap:8px;align-items:flex-start;flex-wrap:wrap">
                    <a href="{{ route('addresses.edit', $address) }}" class="btn btn-sm btn-soft">Ubah</a>
                    @unless ($address->is_primary)
                        <form method="POST" action="{{ route('addresses.primary', $address) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm btn-outline">Jadikan utama</button>
                        </form>
                    @endunless
                    <form method="POST" action="{{ route('addresses.destroy', $address) }}"
                          onsubmit="return confirm('Hapus alamat ini?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline">Hapus</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="card"><p>Belum ada alamat tersimpan.</p></div>
    @endforelse
</div>
@endsection
