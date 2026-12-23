@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-sm">
<h1 class="mb-4 text-2xl font-semibold">Daftar</h1>
@if ($errors->any())<div class="mb-4 rounded-lg bg-red-100 px-4 py-2.5 text-red-800">@foreach ($errors->all() as $m)<p>{{ $m }}</p>@endforeach</div>@endif
<form method="post" action="{{ route('register') }}" class="space-y-4">
    @csrf
    @php $in = 'mt-1 w-full rounded-lg border border-stone-300 p-2.5 font-normal'; @endphp
    <label class="block font-semibold">Nama<input name="name" value="{{ old('name') }}" required autofocus class="{{ $in }}"></label>
    <label class="block font-semibold">Email<input type="email" name="email" value="{{ old('email') }}" required class="{{ $in }}"></label>
    <label class="block font-semibold">Password (min. 8 karakter)<input type="password" name="password" required minlength="8" class="{{ $in }}"></label>
    <label class="block font-semibold">Ulangi password<input type="password" name="password_confirmation" required class="{{ $in }}"></label>
    <button class="w-full rounded-lg bg-amber-800 px-6 py-3 text-white hover:bg-amber-900">Daftar</button>
</form>
<p class="mt-4 text-sm text-stone-600">Sudah punya akun? <a class="text-amber-800 underline" href="{{ route('login') }}">Masuk</a></p>
</div>
@endsection
