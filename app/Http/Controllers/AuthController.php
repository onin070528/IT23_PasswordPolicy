<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PasswordPolicy;
use App\Models\User;
use App\Services\PasswordChecker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $r)
    {
        $cred = $r->validate(['email' => 'required|email', 'password' => 'required']);
        if (Auth::attempt($cred, $r->boolean('remember'))) {
            $r->session()->regenerate();
            ActivityLog::record('login');

            return redirect()->intended('/dashboard');
        }
        ActivityLog::record('login_failed', $cred['email']);

        return back()->withErrors(['email' => 'Invalid email or password.'])->onlyInput('email');
    }

    public function register(Request $r, PasswordChecker $checker)
    {
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users',
            'password' => 'required|confirmed|max:128',
        ]);

        // New accounts must satisfy the administrator's current password policy.
        $res = $checker->check($d['password'], PasswordPolicy::current(), checkBreaches: true);
        if (! $res['compliant']) {
            throw ValidationException::withMessages([
                'password' => 'Password does not meet the policy: '.implode('; ', $res['violations']).'.',
            ]);
        }

        $user = User::create($d); // hashed by the model cast
        Auth::login($user);
        $r->session()->regenerate();
        ActivityLog::record('register');

        return redirect('/dashboard');
    }

    public function logout(Request $r)
    {
        ActivityLog::record('logout');
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/login');
    }
}
