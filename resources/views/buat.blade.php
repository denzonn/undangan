@extends('layouts.app')

@section('width', 'max-w-6xl')

@section('content')
<h1 class="mb-4 text-2xl font-semibold">Buat undangan: {{ $meta['name'] }}</h1>
@include('partials.form', ['inv' => null, 'action' => route('buat.store'), 'submit' => 'Buat undangan'])
@endsection
