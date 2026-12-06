<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required'],
        ]);

        $login = trim($validated['email']);
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $credentials = [
            $field => $field === 'username' ? strtolower($login) : $login,
            'password' => $validated['password'],
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email / username atau password salah.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(
            Auth::user()->canAccessAdminPanel() ? route('admin.reservasi') : route('reservasi.create')
        );
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'regex:/^0\d{9,12}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'phone.regex' => 'No. HP harus diawali 0 dan 10–13 digit angka.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $user = User::create($data + ['role' => 'pelanggan']);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('reservasi.create');
    }

    public function showPhone()
    {
        return view('auth.phone');
    }

    public function savePhone(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'regex:/^0\d{9,12}$/'],
        ], [
            'phone.regex' => 'No. HP harus diawali 0 dan 10–13 digit angka.',
        ]);

        $request->user()->update($data);

        return redirect()->route('reservasi.create');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
