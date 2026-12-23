@extends('layouts.app')

@section('content')
@php $inputType = ['date' => 'date', 'time' => 'time', 'url' => 'url', 'image' => 'url', 'audio' => 'url']; @endphp
<h1 class="mb-4 text-2xl font-semibold">Buat undangan: {{ $meta['name'] }}</h1>

@if ($errors->any())
    <p class="mb-4 rounded-lg bg-red-100 px-4 py-2.5 text-red-800">{{ $errors->first() }}</p>
@endif

<form method="post" action="{{ route('buat.store') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="template" value="{{ $tid }}">

    <label class="block font-semibold">Alamat link
        <input name="slug" required value="{{ old('slug') }}" placeholder="budi-sari"
               class="mt-1 w-full rounded-lg border border-stone-300 p-2.5 font-normal">
        <small class="font-normal text-stone-500">Hasil: {{ request()->getHost() }}/<b>alamat-ini</b></small>
    </label>

    @foreach ($meta['fields'] as $f)
        <label class="block font-semibold">{{ $f['label'] }}
            @if (in_array($f['type'], ['textarea', 'list']))
                <textarea name="{{ $f['key'] }}" rows="3"
                          class="mt-1 w-full rounded-lg border border-stone-300 p-2.5 font-normal">{{ old($f['key']) }}</textarea>
                @if ($f['type'] === 'list')<small class="font-normal text-stone-500">Satu link gambar per baris (https://...)</small>@endif
            @else
                <input type="{{ $inputType[$f['type']] ?? 'text' }}" name="{{ $f['key'] }}" value="{{ old($f['key']) }}"
                       class="mt-1 w-full rounded-lg border border-stone-300 p-2.5 font-normal">
            @endif
        </label>
    @endforeach

    <button class="rounded-lg bg-amber-800 px-6 py-3 text-white hover:bg-amber-900">Buat undangan</button>
</form>
@endsection
