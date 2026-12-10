<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Check if user exists and is not soft deleted
        $user = User::withTrashed()->where('email', $credentials['email'])->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        if ($user->trashed()) {
            // Pesan dibiarkan sama dengan kredensial salah supaya tidak ada bocoran
            // keberadaan/status akun (email enumeration).
            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        if (! Auth::attempt($credentials)) {
            Log::warning('Login gagal', [
                'email' => $credentials['email'],
                'ip' => $request->ip(),
            ]);

            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        $user = Auth::user();

        // Cek apakah akun masih aktif (is_active = true)
        if (! $user->isActiveAccount()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akun tidak aktif. Hubungi admin untuk mengaktifkan kembali.',
            ]);
        }

        // Aturan akses platform per role:
        // - pengawas & kepala_dapur: hanya via aplikasi mobile (Capacitor)
        // - admin, pimpinan & role divisi: hanya via web/desktop browser
        $isMobileApp = str_contains($request->header('User-Agent'), 'GentaCapacitor')
            || $request->cookies->get('capacitor_app') === '1';

        $appOnly = $user->isPengawas() || $user->isKepalaDapur();
        $webOnly = $user->isAdmin() || $user->isPimpinan() || $user->isDivisi();

        if ($appOnly && ! $isMobileApp) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akun '.$user->role.' hanya dapat login melalui aplikasi mobile.',
            ]);
        }

        if ($webOnly && $isMobileApp) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akun '.$user->role.' hanya dapat login melalui web/desktop.',
            ]);
        }

        // Regenerate session AFTER role check to prevent session fixation
        $request->session()->regenerate();

        // Default active room: jika user belum punya active_room_id, set ke room
        // pertama yang bisa diakses (dari user_room_roles). Tidak ada akses room
        // → dibiarkan null (gated di middleware/view, bukan di sini).
        if (! $user->active_room_id) {
            $firstRoom = $user->availableRooms()->first();

            if ($firstRoom) {
                $user->setActiveRoom($firstRoom->id);
            }
        }

        return redirect()->intended(route('dashboard'));
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::withTrashed()->where('email', $request->email)->first();

        if ($user && $user->trashed()) {
            return back()->with(['status' => 'Jika email terdaftar, tautan reset password akan dikirim.']);
        }

        $status = Password::sendResetLink(
            $request->only('email')
        );

        return $status === Password::RESET_LINK_SENT
            ? back()->with(['status' => __($status)])
            : back()->withErrors(['email' => __($status)]);
    }

    public function showResetForm(Request $request, $token = null)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->email]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        $user = User::withTrashed()->where('email', $request->email)->first();

        if ($user && $user->trashed()) {
            // Pesan generik: jangan konfirmasi bahwa email terdaftar (email enumeration).
            return back()->withErrors(['email' => 'Token atau email tidak valid.']);
        }

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => [__($status)]]);
    }

    // Register hanya untuk admin (membuat user lain)

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * Ganti password untuk pengawas (via pengaturan profil).
     */
    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'current_password' => 'required',
            // Aturan password sekali jalan (sama seperti storeUser), bukan min:8 tulis tangan.
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini tidak sesuai.']);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return back()->with('status', 'Password berhasil diperbarui.');
    }

    /**
     * Tampilkan form ganti password untuk akun dengan must_change_password=true.
     */
    public function showChangePassword()
    {
        return view('auth.change-password');
    }

    /**
     * Proses ganti password dan hapus flag must_change_password.
     */
    public function updateChangePassword(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        $user->password = Hash::make($request->password);
        $user->clearMustChangePassword();

        return redirect()->route('dashboard')->with('status', 'Password berhasil diubah. Silakan lanjutkan.');
    }
}
