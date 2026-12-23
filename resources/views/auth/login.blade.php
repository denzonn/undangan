@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-sm">
<h1 class="mb-4 text-2xl font-semibold">Masuk</h1>
@if ($errors->any())<div class="mb-4 rounded-lg bg-red-100 px-4 py-2.5 text-red-800">@foreach ($errors->all() as $m)<p>{{ $m }}</p>@endforeach</div>@endif
<form method="post" action="{{ route('login') }}" class="space-y-4">
    @csrf
    <label class="block font-semibold">Email
        <input type="email" name="email" value="{{ old('email') }}" required autofocus class="mt-1 w-full rounded-lg border border-stone-300 p-2.5 font-normal">
    </label>
    <label class="block font-semibold">Password
        <input type="password" name="password" required class="mt-1 w-full rounded-lg border border-stone-300 p-2.5 font-normal">
    </label>
    <label class="block text-sm"><input type="checkbox" name="ingat" value="1"> Ingat saya</label>
    <button class="w-full rounded-lg bg-amber-800 px-6 py-3 text-white hover:bg-amber-900">Masuk</button>
</form>
<p class="mt-4 text-sm text-stone-600">Belum punya akun? <a class="text-amber-800 underline" href="{{ route('register') }}">Daftar</a></p>
</div>
@endsection
