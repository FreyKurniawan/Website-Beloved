<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') | BELOVED Admin</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/beloved.css') }}">
    @stack('styles')
</head>

<body>
    <div class="admin-shell">
        <aside class="admin-side">
            <a href="{{ route('admin.dashboard') }}" class="brand">
                BELOVED
                <span class="eyebrow" style="display:block;font-weight:400">Admin Toko</span>
            </a>

            @php
            $menu = [
            ['admin.dashboard', 'Ringkasan', 'admin.dashboard'],
            ['admin.products.index', 'Kelola Produk & Drops', 'admin.products.index'],
            ['admin.products.create', 'Tambah Produk', 'admin.products.create'],
            ['admin.stock.index', 'Stok Gudang', 'admin.stock.*'],
            ['admin.reports.index', 'Laporan Penjualan', 'admin.reports.*'],
            ['admin.orders.index', 'Pesanan', 'admin.orders.*'],
            ['admin.customers.index', 'Pelanggan', 'admin.customers.*'],
            ['admin.settings.edit', 'Pengaturan Toko', 'admin.settings.*'],
            ['admin.account.edit', 'Pengaturan Akun', 'admin.account.*'],
            ];
            @endphp

            <nav class="admin-menu">
                @foreach ($menu as [$routeName, $label, $pattern])
                <a href="{{ Route::has($routeName) ? route($routeName) : '#' }}"
                    class="{{ request()->routeIs($pattern) ? 'is-active' : '' }}">{{ $label }}</a>
                @endforeach
            </nav>

            <div style="margin-top:auto;padding:12px 8px;border-top:1px solid var(--line)">
                <strong style="font-size:13px">{{ auth()->user()->name }}</strong>
                <form method="POST" action="{{ route('logout') }}" style="margin-top:8px">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline">Keluar Akun</button>
                </form>
            </div>
        </aside>

        <div class="admin-main">
            <div class="admin-top">
                <span class="eyebrow">@yield('crumb', 'Menu admin')</span>
                <div style="display:flex;gap:12px;align-items:center">
                    <span class="badge badge-green">Toko Aktif</span>
                    <a href="{{ route('home') }}" target="_blank" class="btn btn-sm btn-soft">Lihat Toko</a>
                    <strong style="font-size:12px;letter-spacing:.08em;text-transform:uppercase">Admin Beloved</strong>
                </div>
            </div>

            @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
            @endif
            @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
            @endif

            @yield('content')
        </div>
    </div>
    @stack('scripts')
</body>

</html>