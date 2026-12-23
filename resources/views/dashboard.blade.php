@extends('layouts.app')

@section('width', 'max-w-5xl')

@section('content')
@php $p = auth()->user()->paket(); @endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-2xl font-semibold">Undangan saya</h1>
    <a href="{{ route('home') }}" class="rounded-lg bg-amber-800 px-5 py-2 text-white hover:bg-amber-900">+ Buat undangan baru</a>
</div>
<p class="mb-4 text-sm text-stone-600">Paket <b>{{ $p['label'] }}</b>: {{ $list->count() }} dari {{ $p['maks_undangan'] }} undangan. <a class="text-amber-800 underline" href="{{ route('paket') }}">Lihat paket</a></p>

@forelse ($list as $inv)
    @if ($loop->first)<div class="overflow-x-auto"><table class="w-full bg-white text-left text-sm">
        <tr class="border-b border-stone-200"><th class="p-2">Undangan</th><th class="p-2">Template</th><th class="p-2">Dibuat</th><th class="p-2">RSVP</th><th class="p-2"></th></tr>@endif
    <tr class="border-b border-stone-100 align-top">
        <td class="p-2 font-semibold">/{{ $inv->slug }}</td>
        <td class="p-2">{{ $templates[$inv->template]['name'] ?? $inv->template }}</td>
        <td class="p-2">{{ $inv->created_at->format('d/m/Y') }}</td>
        <td class="p-2">{{ $inv->rsvps_count }}</td>
        <td class="space-x-2 whitespace-nowrap p-2">
            <a class="text-amber-800 underline" href="{{ route('kelola', $inv->slug) }}">Kelola</a>
            <a class="text-amber-800 underline" href="{{ route('kelola.edit', $inv->slug) }}">Edit</a>
            <a class="text-amber-800 underline" href="{{ route('undangan', $inv->slug) }}" target="_blank" rel="noopener">Lihat</a>
            <form method="post" action="{{ route('kelola.destroy', $inv->slug) }}" class="inline" onsubmit="return confirm('Hapus undangan /{{ $inv->slug }} beserta semua RSVP dan file uploadnya? Tidak bisa dibatalkan.')">
                @csrf @method('DELETE')<button class="text-red-700 underline">Hapus</button>
            </form>
        </td>
    </tr>
    @if ($loop->last)</table></div>@endif
@empty
    <p class="rounded-lg bg-white p-6 text-center text-stone-600">Belum ada undangan. <a class="text-amber-800 underline" href="{{ route('home') }}">Pilih template</a> untuk memulai.</p>
@endforelse
@endsection
