@extends('layouts.app')

@section('content')
<h1 class="mb-1 text-2xl font-semibold">Buat undangan online</h1>
<p class="mb-5 text-stone-600">Pilih template, isi data acara, dapatkan link untuk dibagikan.</p>

<div class="grid grid-cols-2 gap-3.5 sm:grid-cols-3">
    @foreach ($templates as $id => $t)
        <div class="flex flex-col overflow-hidden rounded-xl border border-stone-200 bg-white">
            {{-- Thumbnail: iframe ke /preview, diperkecil 40% (390x700 -> 156x280), lazy-load --}}
            <div class="mx-auto mt-3 h-[280px] w-[156px] overflow-hidden rounded-lg border border-stone-200 bg-stone-100">
                <iframe src="{{ route('preview', $id) }}" loading="lazy" tabindex="-1" aria-hidden="true" title="Pratinjau {{ $t['name'] }}"
                        class="pointer-events-none h-[700px] w-[390px] origin-top-left scale-[0.4] border-0"></iframe>
            </div>
            <div class="flex flex-1 flex-col p-4">
                <small class="uppercase text-stone-400">{{ $t['type'] }}@if (!empty($t['premium'])) <b class="text-amber-800">&middot; Premium</b>@endif</small>
                <h3 class="mb-3 mt-1 font-semibold">{{ $t['name'] }}</h3>
                <div class="mt-auto flex flex-col gap-2">
                    <a href="{{ route('buat', ['template' => $id]) }}"
                       class="rounded-lg bg-amber-800 px-3 py-2 text-center text-sm text-white hover:bg-amber-900">Pakai template</a>
                    <a href="{{ route('preview', $id) }}" target="_blank" rel="noopener"
                       class="rounded-lg border border-stone-300 px-3 py-2 text-center text-sm text-stone-700 hover:border-amber-800">Lihat contoh</a>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
