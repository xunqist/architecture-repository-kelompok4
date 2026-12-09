<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $kredensial = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Kunci pembatas: kombinasi email (huruf kecil) dan alamat IP.
        $kunci = Str::transliterate(Str::lower($kredensial['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $detik = RateLimiter::availableIn($kunci);
            AuditLog::catat('login_diblokir', 'users', null, 'Terlalu banyak percobaan login: '.$kredensial['email']);

            return back()
                ->withErrors(['email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$detik} detik."])
                ->onlyInput('email');
        }

        // 'aktif' ikut diperiksa: akun nonaktif tidak bisa masuk.
        if (Auth::attempt($kredensial + ['aktif' => true], $request->boolean('ingat'))) {
            RateLimiter::clear($kunci);
            $request->session()->regenerate();
            AuditLog::catat('login', 'users', Auth::id(), 'Login berhasil');

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($kunci, 300); // hitungan hilang setelah 60 detik

        return back()
            ->withErrors(['email' => 'Email atau kata sandi salah, atau akun sedang dinonaktifkan.'])
            ->onlyInput('email');
    }
}
