<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public static function halamanRole(string $role): string
    {
        return match ($role) {
            'admin' => route('admin.dashboard'),
            'mitra' => route('mitra.dashboard'),
            default => route('user.booking'),
        };
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if ($user && Hash::check($data['password'], $user->password) && $user->status === 'pending') {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun mitra kamu menunggu persetujuan admin.']);
        }

        if (Auth::attempt($data)) {
            $request->session()->regenerate();
            return redirect(self::halamanRole(Auth::user()->role));
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'Email atau password salah.']);
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'min:6'],
            'tipe' => ['required', 'in:user,mitra'],
        ]);

        $user = new User();
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->no_hp = $data['no_hp'] ?? null;
        $user->password = Hash::make($data['password']);
        $user->role = $data['tipe'];                              // hanya user atau mitra
        $user->status = $data['tipe'] === 'mitra' ? 'pending' : 'aktif';
        $user->save();

        return redirect()->route('login')->with('sukses', 'Akun dibuat, silakan login.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}