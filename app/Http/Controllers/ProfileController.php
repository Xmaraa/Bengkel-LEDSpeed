<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('auth.profile', [
            'user' => $request->user(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $rawUsername = trim((string) $request->input('username', ''));
        $request->merge([
            'username' => $rawUsername === '' ? null : strtolower($rawUsername),
            'phone' => trim((string) $request->input('phone', '')) ?: null,
        ]);

        $data = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'username' => [
                'nullable',
                'string',
                'min:3',
                'max:30',
                'regex:/^[a-z0-9._]+$/',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'phone' => ['nullable', 'regex:/^0\d{9,12}$/'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 3 karakter.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.max' => 'Username maksimal 30 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik (.), dan garis bawah (_).',
            'username.unique' => 'Username sudah dipakai akun lain.',
            'phone.regex' => 'No. HP harus diawali 0 dan 10–13 digit angka.',
        ]);

        $user->update($data);

        return redirect()->route('akun.edit')->with('ok', 'Username dan data akun berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();
        $isGoogleAccount = ! empty($user->google_id);

        $rules = [
            'current_password' => $isGoogleAccount ? ['nullable', 'string'] : ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];

        $data = $request->validateWithBag('password', $rules, [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak sama.',
        ]);

        if (! empty($data['current_password']) && ! Hash::check($data['current_password'], $user->password)) {
            return back()
                ->withErrors(['current_password' => 'Password saat ini tidak sesuai.'], 'password');
        }

        $user->update([
            'password' => $data['password'],
        ]);

        $request->session()->regenerate();

        return redirect()->route('akun.edit')->with('ok', 'Password berhasil diperbarui.');
    }
}
