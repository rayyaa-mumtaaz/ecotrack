<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Menampilkan form login.
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Menampilkan form registrasi penyetor.
     */
    public function showRegister()
    {
        return view('auth.register');
    }

    /**
     * Memproses registrasi mandiri. Akun yang dibuat selalu memiliki role penyetor (user);
     * akun petugas dan superadmin hanya dapat dibuat superadmin lewat Kelola Pengguna.
     */
    public function register(Request $request)
    {
        // Hanya name, email, dan password yang diambil. Role tidak pernah dibaca dari input
        // karena kolom role ada di $fillable model User.
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            ...$data,
            'role' => User::ROLE_USER,
        ]);

        // Langsung login setelah mendaftar (tanpa "remember me", sama seperti login biasa)
        Auth::login($user);

        // Cegah session fixation
        $request->session()->regenerate();

        return redirect(self::homeRoute())
            ->with('success', "Registrasi berhasil. Selamat datang, {$user->name}!");
    }

    /**
     * Memproses login.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Tanpa "remember me": cookie remember-me akan login ulang otomatis
        // sehingga auto-logout karena tidak aktif (LogoutIfIdle) tidak berlaku.
        if (! Auth::attempt($credentials)) {
            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->onlyInput('email');
        }

        // Cegah session fixation
        $request->session()->regenerate();

        return redirect()->intended(self::homeRoute());
    }

    /**
     * Logout dan hapus session.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda berhasil logout.');
    }

    /**
     * Halaman awal sesuai role: superadmin & petugas ke dashboard, user ke riwayat setoran.
     */
    public static function homeRoute(): string
    {
        return Auth::user()?->isStaff()
            ? route('admin.dashboard')
            : route('my-deposits.index');
    }
}
