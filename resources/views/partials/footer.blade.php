<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a href="{{ route('home') }}" class="brand">BELOVED</a>
                <p style="margin-top:12px;font-size:13px;color:#444">
                    Pakaian streetwear minimalis dengan bahan katun pilihan dan produksi terbatas.
                </p>
                <p class="eyebrow" style="margin-top:12px">Est. 2024</p>
            </div>
            <div>
                <h4>Koleksi</h4>
                <ul>
                    <li><a href="{{ route('drops.index') }}">Rilis Terbaru</a></li>
                    <li><a href="{{ route('catalog.index') }}">Katalog Produk</a></li>
                    <li><a href="{{ route('gallery.index') }}">Galeri Gaya</a></li>
                    <li><a href="{{ route('archive.index') }}">Arsip Koleksi</a></li>
                </ul>
            </div>
            <div>
                <h4>Akun &amp; Bantuan</h4>
                <ul>
                    <li><a href="{{ auth()->check() && ! auth()->user()->isAdmin() ? route('account.edit') : route('login') }}">Akun Member</a></li>
                    <li><a href="{{ route('orders.index') }}">Lacak Pesanan</a></li>
                    <li><a href="{{ route('catalog.index') }}">Panduan Ukuran</a></li>
                    <li><a href="{{ route('wishlist.index') }}">Wishlist</a></li>
                </ul>
            </div>
            <div>
                <h4>Berlangganan</h4>
                <p style="font-size:13px;color:#444">Dapatkan info rilis terbaru lewat email.</p>
                <p class="eyebrow" style="margin-top:10px">Formulir email hanya tampilan, tidak dibuat pada modul ini.</p>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; {{ date('Y') }} BELOVED Streetwear Indonesia. Hak cipta dilindungi.</span>
        </div>
    </div>
</footer>
