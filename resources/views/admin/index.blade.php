@extends('layouts.app')

@section('width', 'max-w-5xl')

@section('content')
<h1 class="mb-3 text-2xl font-semibold">Admin</h1>
@include('admin.nav')
<div class="grid grid-cols-3 gap-4 text-center">
    @foreach (['pengguna' => 'Pengguna', 'undangan' => 'Undangan', 'rsvp' => 'RSVP'] as $k => $l)
        <div class="rounded-xl border border-stone-200 bg-white p-5"><div class="text-3xl font-semibold">{{ $n[$k] }}</div><div class="text-sm text-stone-500">{{ $l }}</div></div>
    @endforeach
</div>
@endsection
