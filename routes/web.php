<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\RsvpController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

// Publik
Route::get('/', [InvitationController::class, 'home'])->name('home');
Route::view('/paket', 'paket')->name('paket');
Route::get('/preview/{template}', [InvitationController::class, 'preview'])->name('preview');
Route::post('/preview/{template}', [InvitationController::class, 'previewLive'])->middleware('throttle:60,1,preview')->name('preview.live');

// Akun (throttle ketat). Awalan terakhir pada throttle = bucket sendiri per rute (tanpa itu semua rute berbagi satu hitungan per IP).
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:8,1,login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1,register');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Undangan lama berbasis token: hanya untuk mengklaim (setelah diklaim 404).
Route::get('/kelola/{token}', [InvitationController::class, 'claim'])->name('klaim');

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::post('/kelola/{token}/klaim', [InvitationController::class, 'claimStore'])->middleware('throttle:10,1,klaim')->name('klaim.store');

    Route::get('/buat', [InvitationController::class, 'create'])->name('buat');
    Route::post('/buat', [InvitationController::class, 'store'])->middleware('throttle:20,1,buat')->name('buat.store');

    // Kelola: hanya pemilik (atau admin), dicek Policy di InvitationController::owned()
    Route::get('/dashboard', [InvitationController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard/{slug}', [InvitationController::class, 'manage'])->name('kelola');
    Route::get('/dashboard/{slug}/edit', [InvitationController::class, 'edit'])->middleware('throttle:60,1,editform')->name('kelola.edit');
    Route::put('/dashboard/{slug}/edit', [InvitationController::class, 'update'])->middleware('throttle:20,1,update')->name('kelola.update');
    Route::delete('/dashboard/{slug}', [InvitationController::class, 'destroy'])->name('kelola.destroy');
    Route::get('/dashboard/{slug}/rsvp.csv', [InvitationController::class, 'csv'])->middleware('throttle:30,1,csv')->name('kelola.csv');
    Route::delete('/dashboard/{slug}/rsvp/{rsvp}', [InvitationController::class, 'rsvpDestroy'])->whereNumber('rsvp')->name('rsvp.destroy');
    Route::patch('/dashboard/{slug}/rsvp/{rsvp}', [InvitationController::class, 'rsvpToggle'])->whereNumber('rsvp')->name('rsvp.toggle');
});

Route::prefix('admin')->middleware(['auth', 'aktif', 'admin'])->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');
    Route::get('/pengguna', [AdminController::class, 'users'])->name('pengguna');
    Route::patch('/pengguna/{user}', [AdminController::class, 'userUpdate'])->name('pengguna.update');
    Route::get('/undangan', [AdminController::class, 'invitations'])->name('undangan');
    Route::delete('/undangan/{invitation}', [AdminController::class, 'invitationDestroy'])->name('undangan.destroy');
    Route::get('/template', [AdminController::class, 'templates'])->name('template');
    Route::patch('/template/{template}', [AdminController::class, 'templateToggle'])->name('template.toggle');
});

// Cadangan bila symlink public/storage tidak ada; bila ada, web server melayani file langsung.
Route::get('/storage/uploads/{file}', [UploadController::class, 'show'])->where('file', '[a-f0-9]{32}\.(jpg|png|webp|mp3)')->name('upload');

// Harus paling bawah: slug undangan. Slug yang dilarang ada di config/undangan.php.
Route::post('/{slug}/rsvp', [RsvpController::class, 'store'])->middleware('throttle:30,1,rsvp')->name('rsvp.store');
Route::get('/{slug}', [InvitationController::class, 'show'])->name('undangan');
