<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f3f1e9">
    <meta name="description" content="TollMate menghitung estimasi biaya tol di Pulau Jawa dari tarif resmi BPJT, lengkap dengan rincian gerbang dan golongan kendaraan.">
    <title>@yield('title', 'TollMate — rencanakan jalan, tenangkan perjalanan')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body>
    <a class="skip-link" href="#konten">Lewati ke konten</a>
    <header class="site-header">
        <a class="brand" href="{{ route('home') }}" aria-label="TollMate, beranda">
            <span class="brand-mark">t</span><span>tollmate<span class="brand-period">.</span></span>
        </a>
        <nav class="main-nav" aria-label="Navigasi utama">
            <a href="{{ route('home') }}#kalkulator" @if(request()->routeIs('home')) aria-current="page" @endif>Kalkulator</a>
            <a href="{{ route('home') }}#cara-kerja">Cara kerja</a>
            <a href="{{ route('home') }}#sumber-data">Sumber data</a>
            @auth
                <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Perjalanan saya</a>
                @if (auth()->user()->role === 'admin')
                    <a href="{{ route('admin.overview') }}" @if(request()->routeIs('admin.*')) aria-current="page" @endif>Ruang admin</a>
                @endif
            @endauth
        </nav>
        <details class="mobile-menu">
            <summary aria-label="Buka menu">Menu <span aria-hidden="true">☰</span></summary>
            <nav class="mobile-menu-panel" aria-label="Navigasi ponsel">
                <a href="{{ route('home') }}#kalkulator">Kalkulator</a>
                <a href="{{ route('home') }}#cara-kerja">Cara kerja</a>
                <a href="{{ route('home') }}#sumber-data">Sumber data</a>
                @auth
                    <a href="{{ route('dashboard') }}">Perjalanan saya</a>
                    @if (auth()->user()->role === 'admin')<a href="{{ route('admin.overview') }}">Ruang admin</a>@endif
                    <form action="{{ route('logout') }}" method="POST">@csrf<button type="submit">Keluar</button></form>
                @else
                    <a href="{{ route('login') }}">Masuk</a>
                    <a href="{{ route('register') }}">Buat akun</a>
                @endauth
            </nav>
        </details>
        <div class="header-actions">
            @auth
                <span class="user-greeting">Hai, {{ Str::before(auth()->user()->name, ' ') }}</span>
                <form action="{{ route('logout') }}" method="POST">@csrf<button class="button button-quiet" type="submit">Keluar</button></form>
            @else
                <a class="button button-quiet" href="{{ route('login') }}">Masuk</a>
                <a class="button button-dark header-cta" href="{{ route('register') }}">Buat akun <span aria-hidden="true">↗</span></a>
            @endauth
        </div>
    </header>
    <main id="konten">@yield('content')</main>
    <footer class="site-footer">
        <a class="brand brand-small" href="{{ route('home') }}"><span class="brand-mark">t</span><span>tollmate<span class="brand-period">.</span></span></a>
        <p>Estimasi dari tarif resmi BPJT. Perjalanan yang direncanakan terasa lebih ringan.</p>
        <span>© {{ now()->year }} TollMate</span>
    </footer>
</body>
</html>
