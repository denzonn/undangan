<?php

use App\Http\Controllers\InvitationController;
use App\Http\Controllers\RsvpController;
use Illuminate\Support\Facades\Route;

Route::get('/', [InvitationController::class, 'home'])->name('home');
Route::get('/buat', [InvitationController::class, 'create'])->name('buat');
Route::post('/buat', [InvitationController::class, 'store'])->middleware('throttle:20,1')->name('buat.store');
Route::get('/preview/{template}', [InvitationController::class, 'preview'])->name('preview');
Route::get('/kelola/{token}', [InvitationController::class, 'manage'])->name('kelola');

// Harus paling bawah: slug undangan. Slug yang dilarang ada di config/undangan.php.
Route::post('/{slug}/rsvp', [RsvpController::class, 'store'])->middleware('throttle:30,1')->name('rsvp.store');
Route::get('/{slug}', [InvitationController::class, 'show'])->name('undangan');
