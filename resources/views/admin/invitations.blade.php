@extends('layouts.app')

@section('width', 'max-w-5xl')

@section('content')
<h1 class="mb-3 text-2xl font-semibold">Semua undangan</h1>
@include('admin.nav')
<div class="overflow-x-auto"><table class="w-full bg-white text-left text-sm">
    <tr class="border-b border-stone-200"><th class="p-2">Slug</th><th class="p-2">Template</th><th class="p-2">Pemilik</th><th class="p-2">RSVP</th><th class="p-2">Aksi</th></tr>
    @foreach ($list as $inv)
        <tr class="border-b border-stone-100 align-top">
            <td class="p-2 font-semibold">/{{ $inv->slug }}</td><td class="p-2">{{ $inv->template }}</td>
            <td class="p-2">{{ $inv->user?->email ?? '(belum diklaim)' }}</td><td class="p-2">{{ $inv->rsvps_count }}</td>
            <td class="space-x-2 whitespace-nowrap p-2">
                <a class="text-amber-800 underline" href="{{ route('undangan', $inv->slug) }}" target="_blank" rel="noopener">Lihat</a>
                <a class="text-amber-800 underline" href="{{ route('kelola', $inv->slug) }}">Kelola</a>
                <form method="post" action="{{ route('admin.undangan.destroy', $inv) }}" class="inline" onsubmit="return confirm('Hapus undangan ini beserta RSVP dan file uploadnya?')">@csrf @method('DELETE')<button class="text-red-700 underline">Hapus</button></form>
            </td>
        </tr>
    @endforeach
</table></div>
@endsection
