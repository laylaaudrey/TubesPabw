<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login'); 
    }

    public function showRegister()
    {
        return view('auth.register'); 
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        // Optional: batasi domain email (kalau mau)
        $email = strtolower($data['email']);
        $allowed = str_ends_with($email, '@gmail.com') || str_ends_with($email, '@mitigasi.plus');
        if (!$allowed) {
            return back()->withErrors([
                'email' => 'Domain email tidak diizinkan.'
            ])->withInput();
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $email,
            'password' => Hash::make($data['password']),
            'profile_completed' => false, // pastikan kolom ini ada 
        ]);

        auth()->login($user);

        // setelah register biasanya isi profil dulu
        return redirect()->route('profile.setup');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (!auth()->attempt($credentials)) {
            return back()->withErrors([
                'email' => 'Email atau password salah.'
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = auth()->user();
        $email = strtolower($user->email);

        // wajib setup profil dulu
        if (!$user->profile_completed) {
            return redirect()->route('profile.setup');
        }

        // admin
        if (str_ends_with($email, '@mitigasi.plus')) {
            return redirect()->route('dashboard.admin');
        }

        // user
        if (str_ends_with($email, '@gmail.com')) {
            return redirect()->route('dashboard.user');
        }

        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'email' => 'Domain email tidak diizinkan.'
        ]);
    }

    public function logout(Request $request)
    {
        auth()->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
