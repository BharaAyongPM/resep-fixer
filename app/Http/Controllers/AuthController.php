<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

class AuthController extends Controller
{
    public function showLogin()
    {
        // kalau sudah login, langsung ke halaman utama
        if (session('auth_ok')) {
            $intended = session('url.intended') ?: route('resep.fixer.index');
            return redirect()->to($intended);
        }
        return view('auth.login');
    }

    public function login(Request $req)
    {
        $data = $req->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $envUser = env('APP_LOGIN_USER', 'admin');
        $envPass = env('APP_LOGIN_PASS', '');

        if ($data['username'] === $envUser && $data['password'] === $envPass) {
            $req->session()->put('auth_ok', true);
            $req->session()->put('auth_user', $envUser);

            $intended = session('url.intended') ?: route('resep.fixer.index');
            return redirect()->to($intended)->with('status', 'Login berhasil.');
        }

        return back()->withErrors(['username' => 'Username / Password salah'])->withInput();
    }

    public function logout(Request $req)
    {
        $req->session()->forget(['auth_ok', 'auth_user', 'url.intended']);
        $req->session()->invalidate();
        $req->session()->regenerateToken();

        return redirect()->route('login.form')->with('status', 'Anda telah logout.');
    }
}
