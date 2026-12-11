@extends('layouts.app')
 
@section('title', 'Pengaturan Akun')
 
@section('content')
<div class="container section" style="padding-top:40px">
    <p class="eyebrow">Akun saya</p>
    <h1 style="font-size:44px">Pengaturan akun</h1>
    <p class="muted" style="margin-top:6px">Kelola profil, alamat pengiriman, dan keamanan akun Anda.</p>
 
    <div class="account-layout">
        <aside class="account-menu">
            <a href="#profil">Profil saya</a>
            <a href="#alamat">Alamat pengiriman</a>
            <a href="{{ route('addresses.index') }}">Kelola semua alamat</a>
            <a href="#sandi">Kata sandi</a>
            <a href="{{ route('orders.index') }}">Pesanan saya</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-sm btn-outline btn-block" style="margin-top:8px">Keluar akun</button>
            </form>
        </aside>
 
        <div>
            <form method="POST" action="{{ route('account.profile') }}" class="account-card" id="profil">
                @csrf @method('PUT')
                <h2>Profil saya</h2>
                <div class="grid grid-2" style="gap:14px">
                    <div class="field">
                        <label class="label" for="name">Nama lengkap</label>
                        <input class="input" id="name" name="name" value="{{ old('name', $user->name) }}">
                        @error('name') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="email">Email</label>
                        <input class="input" id="email" name="email" value="{{ old('email', $user->email) }}">
                        @error('email') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="phone">Nomor WhatsApp</label>
                        <input class="input" id="phone" name="phone" value="{{ old('phone', $user->phone) }}">
                        @error('phone') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="favorite_size">Ukuran favorit</label>
                        <select class="select" id="favorite_size" name="favorite_size">
                            <option value="">Belum dipilih</option>
                            @foreach (['S', 'M', 'L', 'XL', 'XXL'] as $size)
                                <option value="{{ $size }}" @selected(old('favorite_size', $user->favorite_size) === $size)>{{ $size }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label class="label" for="height_cm">Tinggi badan (cm)</label>
                        <input class="input" type="number" id="height_cm" name="height_cm" value="{{ old('height_cm', $user->height_cm) }}">
                        @error('height_cm') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="weight_kg">Berat badan (kg)</label>
                        <input class="input" type="number" id="weight_kg" name="weight_kg" value="{{ old('weight_kg', $user->weight_kg) }}">
                        @error('weight_kg') <div class="error">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="account-actions"><button class="btn">Simpan profil</button></div>
            </form>
 
            <form method="POST" action="{{ route('account.address') }}" class="account-card" id="alamat">
                @csrf @method('PUT')
                <h2>Alamat pengiriman utama</h2>
                <div class="field">
                    <label class="label" for="address_line">Alamat lengkap</label>
                    <textarea class="textarea" id="address_line" name="address_line">{{ old('address_line', $address->address_line ?? '') }}</textarea>
                    @error('address_line') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="grid grid-2" style="gap:14px">
                    <div class="field">
                        <label class="label" for="city">Kota / kabupaten</label>
                        <input class="input" id="city" name="city" value="{{ old('city', $address->city ?? '') }}">
                        @error('city') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="courier_note">Catatan kurir</label>
                        <input class="input" id="courier_note" name="courier_note" maxlength="120" value="{{ old('courier_note', $address->courier_note ?? '') }}">
                    </div>
                </div>
                <div class="account-actions"><button class="btn">Simpan alamat</button></div>
            </form>
 
            <form method="POST" action="{{ route('account.password') }}" class="account-card" id="sandi">
                @csrf @method('PUT')
                <h2>Keamanan &amp; kata sandi</h2>
                <div class="grid grid-3" style="gap:14px">
                    <div class="field">
                        <label class="label" for="current_password">Kata sandi saat ini</label>
                        <input class="input" type="password" id="current_password" name="current_password">
                        @error('current_password') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="new_password">Kata sandi baru</label>
                        <input class="input" type="password" id="new_password" name="password" placeholder="Minimal 8 karakter">
                        @error('password') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="password_confirmation">Ulangi kata sandi baru</label>
                        <input class="input" type="password" id="password_confirmation" name="password_confirmation">
                    </div>
                </div>
                <div class="account-actions"><button class="btn btn-soft">Ubah kata sandi</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
