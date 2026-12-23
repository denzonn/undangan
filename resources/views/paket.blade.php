@extends('layouts.app')

@section('content')
@php $ps = config('undangan.paket'); $now = auth()->user()?->paketKey(); @endphp
<h1 class="mb-1 text-2xl font-semibold">Paket</h1>
<p class="mb-5 text-stone-600">Mulai gratis, upgrade bila butuh lebih banyak.</p>
<div class="mb-6 grid gap-4 sm:grid-cols-2">
    @foreach ($ps as $key => $p)
        <div class="rounded-xl border bg-white p-5 {{ $now === $key ? 'border-amber-800' : 'border-stone-200' }}">
            <h2 class="text-lg font-semibold">{{ $p['label'] }} @if ($now === $key)<small class="font-normal text-amber-800">(paket Anda)</small>@endif</h2>
            <ul class="mt-3 space-y-1 text-sm">
                <li>Maksimal <b>{{ $p['maks_undangan'] }}</b> undangan</li>
                <li>Galeri maksimal <b>{{ $p['maks_galeri'] }}</b> foto</li>
                <li>Musik latar: <b>{{ $p['musik'] ? 'ya' : 'tidak' }}</b></li>
                <li>Template premium: <b>{{ $key === 'premium' ? 'ya' : 'tidak' }}</b></li>
            </ul>
        </div>
    @endforeach
</div>
<h2 class="mb-1 font-semibold">Cara upgrade ke Premium</h2>
<p class="rounded-lg bg-amber-100 px-4 py-3">{{ config('undangan.kontak_upgrade') }}</p>
@endsection
