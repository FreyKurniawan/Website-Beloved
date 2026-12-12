@extends('layouts.admin')
 
@section('title', 'Pengaturan Toko')
@section('crumb', 'Pengaturan')
 
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush
 
@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}">
    @csrf @method('PUT')
 
    <div class="page-head">
        <div>
            <h1>Pengaturan toko</h1>
            <p class="muted">Identitas brand, biaya pengiriman, dan batas waktu pembayaran.</p>
        </div>
        <button class="btn">Simpan perubahan</button>
    </div>
 
    <div class="split">
        <div>
            <section class="panel">
                <h3>Identitas &amp; gudang</h3>
                <div class="grid grid-2" style="gap:12px">
                    <div class="field">
                        <label class="label" for="brand_name">Nama brand</label>
                        <input class="input" id="brand_name" name="brand_name" value="{{ old('brand_name', $settings['brand_name']) }}">
                        @error('brand_name') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="contact_email">Email kontak</label>
                        <input class="input" id="contact_email" name="contact_email" value="{{ old('contact_email', $settings['contact_email']) }}">
                        @error('contact_email') <div class="error">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="field">
                    <label class="label" for="warehouse_address">Alamat gudang</label>
                    <input class="input" id="warehouse_address" name="warehouse_address" value="{{ old('warehouse_address', $settings['warehouse_address']) }}">
                </div>
                <div class="field">
                    <label class="label" for="warehouse_capacity">Kapasitas gudang (pcs)</label>
                    <input class="input" type="number" min="1" id="warehouse_capacity" name="warehouse_capacity" value="{{ old('warehouse_capacity', $settings['warehouse_capacity']) }}">
                    @error('warehouse_capacity') <div class="error">{{ $message }}</div> @enderror
                </div>
            </section>
 
            <section class="panel">
                <h3>Pembayaran</h3>
                <div class="field">
                    <label class="label" for="qris_expiry_minutes">Batas waktu bayar QRIS (menit)</label>
                    <input class="input" type="number" min="5" max="120" id="qris_expiry_minutes" name="qris_expiry_minutes" value="{{ old('qris_expiry_minutes', $settings['qris_expiry_minutes']) }}">
                    @error('qris_expiry_minutes') <div class="error">{{ $message }}</div> @enderror
                </div>
                <p class="eyebrow">Metode pembayaran aktif: QRIS, Virtual Account, dan COD (diatur pada kode, tidak dari halaman ini).</p>
            </section>
        </div>
 
        <div>
            <section class="panel">
                <h3>Pengiriman</h3>
                <div class="field">
                    <label class="label" for="free_shipping_min">Minimal belanja bebas ongkir (Rp)</label>
                    <input class="input" type="number" min="0" id="free_shipping_min" name="free_shipping_min" value="{{ old('free_shipping_min', $settings['free_shipping_min']) }}">
                    @error('free_shipping_min') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label class="label" for="insurance_fee">Biaya asuransi pengiriman (Rp)</label>
                    <input class="input" type="number" min="0" id="insurance_fee" name="insurance_fee" value="{{ old('insurance_fee', $settings['insurance_fee']) }}">
                    @error('insurance_fee') <div class="error">{{ $message }}</div> @enderror
                </div>
 
                <p class="label">Layanan pengiriman</p>
                @foreach ($services as $service)
                    <div class="service-row">
                        <label class="check">
                            <input type="checkbox" name="services[{{ $service->id }}][is_active]" value="1"
                                   @checked(old('services.' . $service->id . '.is_active', $service->is_active))>
                            {{ $service->courier }} {{ $service->service }}
                        </label>
                        <input class="input" type="number" min="0" name="services[{{ $service->id }}][fee]"
                               value="{{ old('services.' . $service->id . '.fee', $service->fee) }}" style="max-width:130px">
                    </div>
                @endforeach
                @error('services.*.fee') <div class="error">{{ $message }}</div> @enderror
            </section>
        </div>
    </div>
</form>
@endsection
