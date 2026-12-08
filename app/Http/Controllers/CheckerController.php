<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PasswordCheck;
use App\Models\PasswordPolicy;
use App\Services\PasswordChecker;
use Illuminate\Http\Request;

class CheckerController extends Controller
{
    public function index(Request $r)
    {
        return view('checker', [
            'policy' => PasswordPolicy::current(),
            'history' => PasswordCheck::where('user_id', $r->user()->id)->latest()->take(10)->get(),
        ]);
    }

    // Live validation while typing: nothing is saved.
    public function validateLive(Request $r, PasswordChecker $c)
    {
        return $c->check((string) $r->input('password', ''), PasswordPolicy::current());
    }

    // Explicit check: saves the result (never the password) for statistics.
    public function store(Request $r, PasswordChecker $c)
    {
        $pw = $r->validate(['password' => 'required|string|max:128'])['password'];
        $res = $c->check($pw, PasswordPolicy::current(), checkBreaches: true);
        PasswordCheck::create([
            'user_id' => $r->user()->id,
            'score' => $res['score'], 'strength' => $res['strength'],
            'compliant' => $res['compliant'], 'common' => $res['common'],
            'violations' => $res['violations'],
        ]);

        ActivityLog::record('password_checked', $res['strength'].($res['compliant'] ? ' / pass' : ' / fail'));

        return $res;
    }
}
