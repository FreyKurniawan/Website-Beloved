@extends('layouts.app')
 
@section('title', 'Verifikasi Kode')
 
@section('content')
@php($contact = \App\Models\StoreSetting::get('contact_email', 'concierge@beloved.id'))
 
<div class="container">
    @include('auth.partials.reset-topbar', [
        'backUrl' => route('password.request', ['metode' => $state['channel']]),
        'backLabel' => 'Kembali ke lupa sandi',
    ])
 
    <div class="auth-wrap">
        <div class="auth-visual">
            <div><span class="badge badge-soft">Pemulihan Akun</span></div>
            <div>
                <p class="eyebrow" style="color:#bbb">Langkah 2 dari 3</p>
                <h2>Buat kata sandi baru</h2>
            </div>
        </div>
 
        <div>
            <div class="auth-card">
                @include('auth.partials.reset-steps', ['step' => 2])
 
                <h1 style="font-size:36px">Verifikasi kode</h1>
                <p class="eyebrow" style="margin:6px 0 20px">
                    Masukkan 6 digit kode verifikasi yang dikirimkan ke {{ $state['channel'] === 'email' ? 'email' : 'WhatsApp / SMS' }} Anda dan buat kata sandi baru.
                </p>
 
                <div class="code-sent">
                    <span>Kode dikirim ke <strong>{{ $state['identity'] }}</strong></span>
                    <form method="POST" action="{{ route('password.resend') }}">
                        @csrf
                        <button type="submit" class="link-btn" id="resend-btn" data-wait="{{ $wait }}" @disabled($wait > 0)>
                            Kirim ulang<span id="resend-timer">{{ $wait > 0 ? sprintf(' (00:%02d)', $wait) : '' }}</span>
                        </button>
                    </form>
                </div>
 
                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    @method('PUT')
 
                    <div class="field">
                        <label class="label">
                            <span>Kode verifikasi (6 digit)</span>
                            <span class="eyebrow">Berlaku {{ $ttl }} menit</span>
                        </label>
                        <div class="otp" data-otp>
                            @for ($i = 0; $i < 6; $i++)
                                <input class="otp-box" name="digits[]" inputmode="numeric" maxlength="1" required
                                       autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}" aria-label="Digit {{ $i + 1 }}">
                            @endfor
                        </div>
                        @error('code') <div class="error">{{ $message }}</div> @enderror
                    </div>
 
                    <div class="field">
                        <label class="label" for="password">Kata sandi baru</label>
                        <input class="input" type="password" id="password" name="password" placeholder="Minimal 8 karakter">
                        @error('password') <div class="error">{{ $message }}</div> @enderror
                    </div>
 
                    <div class="field">
                        <label class="label" for="password_confirmation">Konfirmasi kata sandi baru</label>
                        <input class="input" type="password" id="password_confirmation" name="password_confirmation"
                               placeholder="Ulangi kata sandi baru">
                    </div>
 
                    <button type="submit" class="btn btn-block">Verifikasi &amp; simpan sandi &check;</button>
                </form>
 
                <p class="auth-foot">
                    <span>Salah alamat email atau nomor HP?</span>
                    <a href="{{ route('password.request', ['metode' => $state['channel']]) }}"><strong>Ganti tujuan kirim &rarr;</strong></a>
                </p>
            </div>
 
            <p class="auth-help">
                <span>Butuh bantuan pemulihan akun?</span>
                <a href="mailto:{{ $contact }}"><strong>Hubungi kami &rarr;</strong></a>
            </p>
        </div>
    </div>
</div>
@endsection
 
@push('scripts')
<script>
// Enam kotak kode: pindah otomatis, Backspace mundur, dan tempel 6 digit sekaligus.
document.querySelectorAll('[data-otp]').forEach(function (wrap) {
    var boxes = wrap.querySelectorAll('input');
    boxes.forEach(function (box, i) {
        box.addEventListener('input', function () {
            box.value = box.value.replace(/\D/g, '').slice(0, 1);
            if (box.value && boxes[i + 1]) boxes[i + 1].focus();
        });
        box.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && !box.value && boxes[i - 1]) boxes[i - 1].focus();
        });
        box.addEventListener('paste', function (e) {
            var digits = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, 6);
            if (!digits) return;
            e.preventDefault();
            digits.split('').forEach(function (d, j) { boxes[j].value = d; });
            boxes[digits.length - 1].focus();
        });
    });
});
 
// Hitung mundur tombol Kirim ulang (00:45).
(function () {
    var btn = document.getElementById('resend-btn');
    var label = document.getElementById('resend-timer');
    var wait = parseInt(btn.dataset.wait, 10);
    if (!wait) return;
    var timer = setInterval(function () {
        wait--;
        label.textContent = wait > 0 ? ' (00:' + String(wait).padStart(2, '0') + ')' : '';
        if (wait <= 0) { btn.disabled = false; clearInterval(timer); }
    }, 1000);
})();
</script>
@endpush
