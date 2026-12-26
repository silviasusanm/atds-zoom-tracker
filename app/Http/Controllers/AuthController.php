<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'nomor_induk' => ['required', 'string'],
            'password'    => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            return Auth::user()->role === 'dosen'
                ? redirect()->route('dosen.dashboard')
                : redirect()->route('mahasiswa.dashboard');
        }

        return back()->withErrors([
            'nomor_induk' => 'NIM/NIDN atau kata sandi yang dimasukkan tidak sesuai.',
        ])->onlyInput('nomor_induk');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
