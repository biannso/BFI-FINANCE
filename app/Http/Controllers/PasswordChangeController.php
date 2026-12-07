<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordChangeController extends Controller
{
    public function edit(): View
    {
        abort_unless(auth()->user()->password_reset_required, 404);

        return view('auth.force-password-change');
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->password_reset_required, 404);
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(10)->letters()->numbers()],
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => $data['password'],
            'password_reset_required' => false,
        ])->save();
        $request->session()->regenerate();

        $destination = match ($user->role) {
            'operation_manager' => 'manager.dashboard',
            'operational_staff' => 'dashboard',
            default => 'needs.create',
        };

        return redirect()->route($destination)->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
