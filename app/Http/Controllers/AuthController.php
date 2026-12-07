<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function showRegistration(): View
    {
        return view('auth.register');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])->onlyInput('email');
        }

        if ($user->status !== 'active') {
            $message = match ($user->status) {
                'pending' => 'Akun Anda menunggu verifikasi. Silakan coba lagi setelah disetujui.',
                'suspended' => 'Akun Anda ditangguhkan. Hubungi administrator.',
                default => 'Akun Anda tidak aktif. Hubungi administrator.',
            };

            return back()->withErrors(['email' => $message])->onlyInput('email');
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->password_reset_required) {
            return redirect()->route('account.password.change');
        }

        $destination = match ($user->role) {
            'operation_manager' => 'manager.dashboard',
            'operational_staff' => 'dashboard',
            'support_staff' => 'dashboard.role',
            'vendor' => 'vendor.dashboard',
            default => 'needs.create',
        };

        return $destination === 'dashboard.role'
            ? redirect()->route($destination, ['role' => 'support'])
            : redirect()->route($destination);
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'username' => strtolower(trim((string) $request->input('username'))),
        ]);
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        DB::transaction(function () use ($data): void {
            $user = User::create([
                'name' => $data['company_name'],
                'company_name' => $data['company_name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'vendor',
                'status' => 'pending',
            ]);

            $vendor = Vendor::create([
                'vendor_code' => 'TMP-'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
                'user_id' => $user->id,
                'name' => $data['company_name'],
                'email' => $data['email'],
                'status' => 'pending',
            ]);
            $vendor->update(['vendor_code' => 'VEN-'.str_pad((string) $vendor->id, 5, '0', STR_PAD_LEFT)]);
        });

        return redirect()->route('login')->with('status', 'Pendaftaran berhasil. Akun Anda menunggu verifikasi sebelum dapat digunakan.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dari akun.');
    }
}
