<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;      // maksimal gagal
    private const LOCKOUT_SECONDS = 60;  // lama kunci (detik)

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
     * Memproses login. Dibatasi 5 kali gagal per kombinasi email + IP;
     * setelah itu login dikunci sementara.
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

        $key = $this->throttleKey($request);

        // Sudah terlalu sering gagal -> tolak, bahkan sebelum cek password
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            return back()
                ->withErrors(['email' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik."])
                ->onlyInput('email');
        }

        // Tanpa "remember me": cookie remember-me akan login ulang otomatis
        // sehingga auto-logout karena tidak aktif (LogoutIfIdle) tidak berlaku.
        if (! Auth::attempt($credentials)) {
            RateLimiter::hit($key, self::LOCKOUT_SECONDS);

            $sisa = RateLimiter::remaining($key, self::MAX_ATTEMPTS);
            $pesan = $sisa > 0
                ? "Email atau password salah. Sisa percobaan: {$sisa}."
                : 'Email atau password salah. Login dikunci sementara karena terlalu banyak percobaan.';

            return back()
                ->withErrors(['email' => $pesan])
                ->onlyInput('email');
        }

        // Login berhasil -> reset hitungan gagal
        RateLimiter::clear($key);

        // Cegah session fixation
        $request->session()->regenerate();

        return redirect()->intended(self::homeRoute());
    }

    /**
     * Kunci pembatas: gabungan email + IP, supaya satu orang yang salah
     * tidak mengunci akun orang lain dari IP yang berbeda.
     */
    private function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());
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
