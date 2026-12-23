@extends('layouts.app')

@section('width', 'max-w-5xl')

@section('content')
<h1 class="mb-3 text-2xl font-semibold">Template</h1>
@include('admin.nav')
<p class="mb-3 text-sm text-stone-600">Template nonaktif tidak tampil di beranda/buat baru. Undangan yang sudah ada tetap tampil.</p>
<table class="w-full bg-white text-left text-sm">
    <tr class="border-b border-stone-200"><th class="p-2">Template</th><th class="p-2">Paket</th><th class="p-2">Status</th><th class="p-2"></th></tr>
    @foreach ($templates as $id => $t)
        @php $mati = in_array($id, $off, true); @endphp
        <tr class="border-b border-stone-100">
            <td class="p-2">{{ $t['name'] }} <small class="text-stone-400">{{ $id }}</small></td>
            <td class="p-2">{{ !empty($t['premium']) ? 'premium' : 'gratis' }}</td>
            <td class="p-2">{{ $mati ? 'nonaktif' : 'aktif' }}</td>
            <td class="p-2"><form method="post" action="{{ route('admin.template.toggle', $id) }}">@csrf @method('PATCH')<button class="text-amber-800 underline">{{ $mati ? 'Aktifkan' : 'Nonaktifkan' }}</button></form></td>
        </tr>
    @endforeach
</table>
@endsection
