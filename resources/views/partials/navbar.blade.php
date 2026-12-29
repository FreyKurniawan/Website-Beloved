@php($cartCount = array_sum(session('cart', [])))

<header class="nav">
    <div class="container nav-inner">
        <a href="{{ route('home') }}" class="brand">BELOVED</a>

        <nav class="nav-links">
            <a href="{{ route('drops.index') }}" class="{{ request()->routeIs('drops.*') ? 'is-active' : '' }}">Rilis Terbaru</a>
            <a href="{{ route('catalog.index') }}" class="{{ request()->routeIs('catalog.*', 'products.*') ? 'is-active' : '' }}">Katalog</a>
            <a href="{{ route('gallery.index') }}" class="{{ request()->routeIs('gallery.*') ? 'is-active' : '' }}">Galeri Gaya</a>
            <a href="{{ route('archive.index') }}" class="{{ request()->routeIs('archive.*') ? 'is-active' : '' }}">Arsip</a>
            @auth
            @unless (auth()->user()->isAdmin())
            <a href="{{ route('orders.index') }}" class="{{ request()->routeIs('orders.*', 'reviews.*', 'exchange.*') ? 'is-active' : '' }}">Pesanan Saya</a>
            <a href="{{ route('wishlist.index') }}" class="{{ request()->routeIs('wishlist.*') ? 'is-active' : '' }}">Wishlist</a>
            @endunless
            @endauth
        </nav>

        <div class="nav-tools">
            <form action="{{ route('catalog.index') }}" method="GET" class="nav-search">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari artikel...">
                <button type="submit">CARI</button>
            </form>

            <a href="{{ route('cart.index') }}" class="nav-link">
                Keranjang
                @if ($cartCount > 0)
                <span class="cart-count">{{ $cartCount }}</span>
                @endif
            </a>

            @auth
            @if (auth()->user()->isAdmin())
            <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-soft">Admin</a>
            @endif

            <a href="{{ auth()->user()->isAdmin() ? route('admin.account.edit') : route('account.edit') }}" class="nav-link">
                {{ Str::limit(auth()->user()->name, 18) }}
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline">Keluar</button>
            </form>
            @else
            <a href="{{ route('login') }}" class="btn btn-sm">Login / Sign Up</a>
            @endauth
        </div>
    </div>
</header>