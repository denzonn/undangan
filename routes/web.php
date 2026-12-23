<?php

use App\Http\Controllers\InvitationController;
use App\Http\Controllers\RsvpController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

Route::get('/', [InvitationController::class, 'home'])->name('home');
Route::get('/buat', [InvitationController::class, 'create'])->name('buat');
Route::post('/buat', [InvitationController::class, 'store'])->middleware('throttle:20,1')->name('buat.store');
Route::get('/preview/{template}', [InvitationController::class, 'preview'])->name('preview');
Route::post('/preview/{template}', [InvitationController::class, 'previewLive'])->middleware('throttle:60,1')->name('preview.live');
Route::get('/kelola/{token}', [InvitationController::class, 'manage'])->name('kelola');
Route::get('/kelola/{token}/edit', [InvitationController::class, 'edit'])->middleware('throttle:60,1')->name('kelola.edit');
Route::put('/kelola/{token}/edit', [InvitationController::class, 'update'])->middleware('throttle:20,1')->name('kelola.update');
Route::get('/kelola/{token}/rsvp.csv', [InvitationController::class, 'csv'])->middleware('throttle:30,1')->name('kelola.csv');

// Cadangan bila symlink public/storage tidak ada; bila ada, web server melayani file langsung.
Route::get('/storage/uploads/{file}', [UploadController::class, 'show'])->where('file', '[a-f0-9]{32}\.(jpg|png|webp|mp3)')->name('upload');

// Harus paling bawah: slug undangan. Slug yang dilarang ada di config/undangan.php.
Route::post('/{slug}/rsvp', [RsvpController::class, 'store'])->middleware('throttle:30,1')->name('rsvp.store');
Route::get('/{slug}', [InvitationController::class, 'show'])->name('undangan');
