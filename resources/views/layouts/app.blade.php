<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-stone-50 text-stone-800 antialiased">
    <header class="border-b border-stone-200 bg-white px-5 py-3.5">
        <a href="{{ route('home') }}" class="font-semibold text-amber-800">💌 {{ config('app.name') }}</a>
    </header>
    <main class="mx-auto @yield('width', 'max-w-3xl') px-4 pb-16 pt-6">
        @yield('content')
    </main>
</body>
</html>
