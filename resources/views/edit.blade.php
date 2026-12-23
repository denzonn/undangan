@extends('layouts.app')

@section('width', 'max-w-6xl')

@section('content')
<h1 class="mb-1 text-2xl font-semibold">Edit undangan: {{ $meta['name'] }}</h1>
<p class="mb-4"><a class="text-amber-800 underline" href="{{ route('kelola', $inv->token) }}">&larr; Kembali ke kelola</a></p>
@include('partials.form', ['action' => route('kelola.update', $inv->token), 'submit' => 'Simpan perubahan'])
@endsection
