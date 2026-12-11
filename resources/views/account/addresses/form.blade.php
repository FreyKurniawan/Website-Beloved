@extends('layouts.app')

@section('title', $address->exists ? 'Ubah Alamat' : 'Tambah Alamat')

@section('content')
<div class="container section" style="padding-top:40px;max-width:760px">
    <p class="eyebrow">Alamat saya</p>
    <h1 style="font-size:40px">{{ $address->exists ? 'Ubah alamat' : 'Tambah alamat' }}</h1>

    <form method="POST" class="account-card" style="margin-top:20px"
          action="{{ $address->exists ? route('addresses.update', $address) : route('addresses.store') }}">
        @csrf
        @if ($address->exists) @method('PUT') @endif

        <div class="grid grid-2" style="gap:14px">
            <div class="field">
                <label class="label" for="label">Label</label>
                <input class="input" id="label" name="label" value="{{ old('label', $address->label) }}">
                @error('label') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label class="label" for="recipient_name">Nama penerima</label>
                <input class="input" id="recipient_name" name="recipient_name" value="{{ old('recipient_name', $address->recipient_name) }}">
                @error('recipient_name') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label class="label" for="phone">Nomor ponsel</label>
                <input class="input" id="phone" name="phone" value="{{ old('phone', $address->phone) }}">
                @error('phone') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label class="label" for="city">Kota / kabupaten</label>
                <input class="input" id="city" name="city" value="{{ old('city', $address->city) }}">
                @error('city') <div class="error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="field">
            <label class="label" for="address_line">Alamat lengkap</label>
            <textarea class="textarea" id="address_line" name="address_line">{{ old('address_line', $address->address_line) }}</textarea>
            @error('address_line') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="grid grid-2" style="gap:14px">
            <div class="field">
                <label class="label" for="postal_code">Kode pos</label>
                <input class="input" id="postal_code" name="postal_code" value="{{ old('postal_code', $address->postal_code) }}">
                @error('postal_code') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label class="label" for="courier_note">Catatan kurir</label>
                <input class="input" id="courier_note" name="courier_note" value="{{ old('courier_note', $address->courier_note) }}">
                @error('courier_note') <div class="error">{{ $message }}</div> @enderror
            </div>
        </div>

        <label style="display:flex;gap:8px;align-items:center;margin-top:8px">
            <input type="checkbox" name="is_primary" value="1" @checked(old('is_primary', $address->is_primary))>
            Jadikan alamat utama
        </label>

        <div class="account-actions" style="margin-top:16px">
            <button class="btn">Simpan alamat</button>
            <a href="{{ route('addresses.index') }}" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>
@endsection
