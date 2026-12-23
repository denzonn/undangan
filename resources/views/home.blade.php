@extends('layouts.app')

@section('content')
<h1 class="mb-1 text-2xl font-semibold">Buat undangan online</h1>
<p class="mb-5 text-stone-600">Pilih template, isi data acara, dapatkan link untuk dibagikan.</p>

<div class="grid grid-cols-2 gap-3.5 sm:grid-cols-3">
    @foreach ($templates as $id => $t)
        <a href="{{ route('buat', ['template' => $id]) }}"
           class="rounded-xl border border-stone-200 bg-white p-4 transition hover:border-amber-800">
            <small class="uppercase text-stone-400">{{ $t['type'] }}</small>
            <h3 class="mb-2 mt-1 font-semibold">{{ $t['name'] }}</h3>
            <span class="text-amber-800">Pakai template →</span>
        </a>
    @endforeach
</div>
@endsection
