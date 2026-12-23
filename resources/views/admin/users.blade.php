@extends('layouts.app')

@section('width', 'max-w-5xl')

@section('content')
<h1 class="mb-3 text-2xl font-semibold">Pengguna</h1>
@include('admin.nav')
<div class="overflow-x-auto"><table class="w-full bg-white text-left text-sm">
    <tr class="border-b border-stone-200"><th class="p-2">Nama</th><th class="p-2">Email</th><th class="p-2">Paket</th><th class="p-2">Undangan</th><th class="p-2">Status</th><th class="p-2">Aksi</th></tr>
    @foreach ($users as $u)
        @php $aksi = fn ($a, $l, $cls = 'text-amber-800') => '<form method="post" action="' . route('admin.pengguna.update', $u) . '" class="inline">' . csrf_field() . method_field('PATCH') . '<input type="hidden" name="aksi" value="' . $a . '"><button class="underline ' . $cls . '">' . $l . '</button></form>'; @endphp
        <tr class="border-b border-stone-100 align-top">
            <td class="p-2">{{ $u->name }}</td><td class="p-2">{{ $u->email }}</td>
            <td class="p-2">{{ $u->plan }}</td><td class="p-2">{{ $u->invitations_count }}</td>
            <td class="p-2">{{ $u->is_admin ? 'admin ' : '' }}{{ $u->blocked_at ? 'diblokir' : '' }}</td>
            <td class="space-x-2 whitespace-nowrap p-2">
                {!! $u->plan === 'premium' ? $aksi('gratis', 'Jadikan gratis') : $aksi('premium', 'Jadikan premium') !!}
                @if (!$u->is(auth()->user()))
                    {!! $u->is_admin ? $aksi('cabut_admin', 'Cabut admin') : $aksi('jadikan_admin', 'Jadikan admin') !!}
                    {!! $u->blocked_at ? $aksi('buka_blokir', 'Buka blokir') : $aksi('blokir', 'Blokir', 'text-red-700') !!}
                @endif
            </td>
        </tr>
    @endforeach
</table></div>
@endsection
