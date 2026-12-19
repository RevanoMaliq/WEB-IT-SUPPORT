<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            $user = User::where('email', $credentials['email'])->first();
            AuditLogger::log('login_failed', 'Login gagal: '.$credentials['email'], $user, userId: $user?->id);
            throw ValidationException::withMessages(['email' => 'Email atau password salah, atau akun tidak aktif.']);
        }

        $request->session()->regenerate();
        $user = $request->user();
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->saveQuietly();
        AuditLogger::log('login', 'Login: '.$user->name, $user);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request)
    {
        if ($request->user()) {
            AuditLogger::log('logout', 'Logout: '.$request->user()->name, $request->user());
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
