<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/** Autentikasi sesi sederhana (tanpa package). Throttle ada di routes/web.php. */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $cred['email'] = strtolower($cred['email']);

        // Satu pesan untuk email tidak ada / password salah (tidak membocorkan keberadaan email).
        if (!Auth::attempt($cred, $request->boolean('ingat'))) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Email atau password salah.']);
        }
        if (Auth::user()->blocked_at) {
            Auth::logout();

            return back()->withInput($request->only('email'))->withErrors(['email' => 'Akun ini dinonaktifkan.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->merge(['email' => strtolower((string) $request->input('email'))]);
        $v = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'email.unique' => 'Email sudah terdaftar.', // ponytail: daftar pasti membocorkan email terdaftar; dibatasi throttle
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $user = User::create($v); // password di-hash lewat cast
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
