@extends('layouts.app')

@section('content')
@php $link = route('undangan', $inv->slug); @endphp
<h1 class="mb-3 text-2xl font-semibold">Kelola undangan</h1>
<p class="mb-5 rounded-lg bg-amber-100 px-4 py-2.5">Simpan halaman ini (bookmark). Link ini adalah satu-satunya akses untuk mengelola undangan.</p>

<h3 class="mb-1 font-semibold">Link undangan</h3>
<p class="mb-5"><a class="text-amber-800 underline" href="{{ $link }}" target="_blank">{{ $link }}</a></p>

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

<h3 class="mb-2 font-semibold">RSVP &amp; ucapan ({{ $rsvps->count() }})</h3>
<table class="w-full bg-white text-left">
    <tr class="border-b border-stone-200"><th class="p-2">Nama</th><th class="p-2">Status</th><th class="p-2">Jml</th><th class="p-2">Ucapan</th></tr>
    @foreach ($rsvps as $r)
        <tr class="border-b border-stone-100 align-top">
            <td class="p-2">{{ $r->name }}</td><td class="p-2">{{ $r->status }}</td>
            <td class="p-2">{{ $r->guests }}</td><td class="p-2">{{ $r->message }}</td>
        </tr>
    @endforeach
</table>
@endsection
