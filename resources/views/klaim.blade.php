@extends('layouts.app')

@section('content')
<h1 class="mb-3 text-2xl font-semibold">Klaim undangan ini</h1>
<p class="mb-4">Undangan <b>/{{ $inv->slug }}</b> dibuat sebelum ada akun. Klaim ke akun Anda agar bisa mengelolanya dari dashboard. Setelah diklaim, link rahasia ini tidak dipakai lagi untuk akses.</p>
@auth
    <form method="post" action="{{ route('klaim.store', $inv->token) }}">@csrf
        <button class="rounded-lg bg-amber-800 px-6 py-3 text-white hover:bg-amber-900">Klaim sebagai {{ auth()->user()->name }}</button>
    </form>
@else
    <p class="space-x-3">
        <a class="inline-block rounded-lg bg-amber-800 px-6 py-3 text-white hover:bg-amber-900" href="{{ route('login') }}">Masuk untuk klaim</a>
        <a class="text-amber-800 underline" href="{{ route('register') }}">atau daftar akun baru</a>
    </p>
@endauth
@endsection
