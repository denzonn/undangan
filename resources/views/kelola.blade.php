@extends('layouts.app')

@section('content')
@php $link = route('undangan', $inv->slug); @endphp
<h1 class="mb-3 text-2xl font-semibold">Kelola undangan</h1>
<p class="mb-4"><a class="text-amber-800 underline" href="{{ route('dashboard') }}">&larr; Dashboard</a></p>

<h3 class="mb-1 font-semibold">Link undangan</h3>
<p class="mb-3"><a class="text-amber-800 underline" href="{{ $link }}" target="_blank">{{ $link }}</a></p>
<p class="mb-5"><a href="{{ route('kelola.edit', $inv->slug) }}" class="inline-block rounded-lg bg-amber-800 px-5 py-2 text-white hover:bg-amber-900">Edit undangan</a></p>

<h3 class="mb-1 font-semibold">Link per tamu</h3>
<textarea id="names" rows="4" placeholder="Satu nama tamu per baris"
          class="w-full rounded-lg border border-stone-300 p-2.5"></textarea>
<ul id="links" class="mb-6 mt-2 space-y-3"></ul>
<script>
const base = @json($link), ta = document.getElementById('names'), ul = document.getElementById('links');
ta.oninput = () => {
  ul.innerHTML = '';
  ta.value.split('\n').map(n => n.trim()).filter(Boolean).forEach(n => {
    const url = base + '?to=' + encodeURIComponent(n), li = document.createElement('li');
    li.innerHTML = '<b></b> <a class="text-amber-800 underline" target="_blank">kirim via WhatsApp</a><br><small class="text-stone-500"></small>';
    li.querySelector('b').textContent = n;
    li.querySelector('small').textContent = url;
    li.querySelector('a').href = 'https://wa.me/?text=' + encodeURIComponent('Kepada ' + n + ', kami mengundang Anda: ' + url);
    ul.appendChild(li);
  });
};
</script>

<div class="mb-2 flex items-center justify-between">
    <h3 class="font-semibold">RSVP &amp; ucapan ({{ $rsvps->count() }})</h3>
    <a href="{{ route('kelola.csv', $inv->slug) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm hover:border-amber-800">Unduh CSV</a>
</div>
<p class="mb-3 text-sm text-stone-600">Hadir: <b>{{ $sum['hadir'] }}</b> &middot; Tidak hadir: <b>{{ $sum['tidak'] }}</b> &middot; Ragu: <b>{{ $sum['ragu'] }}</b> &middot; Total tamu hadir: <b>{{ $sum['tamu'] }}</b></p>
<table class="w-full bg-white text-left">
    <tr class="border-b border-stone-200"><th class="p-2">Nama</th><th class="p-2">Status</th><th class="p-2">Jml</th><th class="p-2">Ucapan</th><th class="p-2"></th></tr>
    @foreach ($rsvps as $r)
        <tr class="border-b border-stone-100 align-top">
            <td class="p-2">{{ $r->name }}</td><td class="p-2">{{ $r->status }}</td>
            <td class="p-2">{{ $r->guests }}</td><td class="p-2">{{ $r->message }}@if ($r->hidden) <em class="text-stone-400">(disembunyikan)</em>@endif</td>
            <td class="space-y-1 whitespace-nowrap p-2 text-sm">
                <form method="post" action="{{ route('rsvp.toggle', [$inv->slug, $r->id]) }}">@csrf @method('PATCH')<button class="text-amber-800 underline">{{ $r->hidden ? 'Tampilkan' : 'Sembunyikan' }}</button></form>
                <form method="post" action="{{ route('rsvp.destroy', [$inv->slug, $r->id]) }}" onsubmit="return confirm('Hapus RSVP ini?')">@csrf @method('DELETE')<button class="text-red-700 underline">Hapus</button></form>
            </td>
        </tr>
    @endforeach
</table>
@endsection
