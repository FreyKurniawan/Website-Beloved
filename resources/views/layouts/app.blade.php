<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') | BELOVED</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/beloved.css') }}">
    @stack('styles')
</head>
<body>
    @include('partials.navbar')
    @include('partials.alerts')
 
    <main>
        @yield('content')
    </main>
 
    @include('partials.footer')
    @stack('scripts')
</body>
</html>
