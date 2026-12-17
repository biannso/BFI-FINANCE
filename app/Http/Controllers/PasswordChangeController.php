<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordChangeController extends Controller
{
    public function edit(): View|RedirectResponse
    {
        $user = auth()->user();
        if (! $user->password_reset_required) {
            return redirect()->route($this->dashboardRoute($user));
        }

        return view('auth.force-password-change');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->password_reset_required) {
            return redirect()->route($this->dashboardRoute($user));
        }

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(10)->letters()->numbers()],
        ]);

        $user->forceFill([
            'password' => $data['password'],
            'password_reset_required' => false,
        ])->save();
        $request->session()->regenerate();

        return redirect()->route($this->dashboardRoute($user))->with('status', 'Kata sandi berhasil diperbarui.');
    }

    private function dashboardRoute(User $user): string
    {
        return match ($user->role) {
            'operation_manager' => 'manager.dashboard',
            'operational_staff' => 'dashboard',
            'vendor' => 'vendor.dashboard',
            default => 'needs.create',
        };
    }
}
