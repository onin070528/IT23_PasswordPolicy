<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PasswordCheck;
use App\Models\PasswordPolicy;
use App\Services\PasswordChecker;
use Illuminate\Http\Request;

class PasswordApiController extends Controller
{
    // GET /api/v1/policy — lets client systems mirror the rules in their own forms.
    public function policy(Request $r)
    {
        $p = PasswordPolicy::forUser($r->attributes->get('api_key')->user_id);

        return ['data' => collect($p->toArray())->except(['id', 'user_id', 'created_at', 'updated_at'])];
    }

    // POST /api/v1/password/check — the password is never stored or logged.
    // Optional `user_ref` (email or ID from the calling system) lets us report per user.
    public function check(Request $r, PasswordChecker $c)
    {
        $in = $r->validate([
            'password' => 'required|string|max:128',
            'user_ref' => 'nullable|string|max:255',
        ]);
        $policy = PasswordPolicy::forUser($r->attributes->get('api_key')->user_id);
        $res = $c->check($in['password'], $policy, checkBreaches: true);
        $source = $r->attributes->get('api_key')->name;
        $ref = $in['user_ref'] ?? null;

        PasswordCheck::create([
            'user_id' => null,
            'api_key_id' => $r->attributes->get('api_key')->id,
            'source' => $source,
            'user_ref' => $ref,
            'score' => $res['score'], 'strength' => $res['strength'],
            'compliant' => $res['compliant'], 'common' => $res['common'],
            'violations' => $res['violations'],
        ]);

        ActivityLog::record(
            'api_password_checked',
            $source.($ref ? " ($ref)" : '').': '.$res['strength'].($res['compliant'] ? ' / pass' : ' / fail')
        );

        return ['data' => $res];
    }
}
