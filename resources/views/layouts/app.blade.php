<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-stone-50 text-stone-800 antialiased">
    <header class="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-stone-200 bg-white px-5 py-3.5 text-sm">
        <a href="{{ route('home') }}" class="mr-auto text-base font-semibold text-amber-800">💌 {{ config('app.name') }}</a>
        <a href="{{ route('paket') }}" class="hover:underline">Paket</a>
        @auth
            <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
            @if (auth()->user()->is_admin)<a href="{{ route('admin.index') }}" class="hover:underline">Admin</a>@endif
            <span class="text-stone-500">{{ auth()->user()->name }}</span>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="text-amber-800 underline">Keluar</button></form>
        @else
            <a href="{{ route('login') }}" class="hover:underline">Masuk</a>
            <a href="{{ route('register') }}" class="rounded-lg bg-amber-800 px-3 py-1.5 text-white hover:bg-amber-900">Daftar</a>
        @endauth
    </header>
    <main class="mx-auto @yield('width', 'max-w-3xl') px-4 pb-16 pt-6">
        @if (session('ok'))<p class="mb-4 rounded-lg bg-green-100 px-4 py-2.5 text-green-800">{{ session('ok') }}</p>@endif
        @if (session('error'))<p class="mb-4 rounded-lg bg-red-100 px-4 py-2.5 text-red-800">{{ session('error') }}</p>@endif
        @yield('content')
    </main>
</body>
</html>
