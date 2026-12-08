<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PasswordPolicy;
use Illuminate\Http\Request;

// A user's own policy, applied to the systems connected with their API keys.
class PolicyController extends Controller
{
    public function edit(Request $r)
    {
        return view('policy', [
            'policy' => PasswordPolicy::forUser($r->user()->id),
            'action' => '/my-policy',
            'title' => 'My Password Policy',
        ]);
    }

    public function update(Request $r)
    {
        $d = $r->validate(['min_length' => 'required|integer|min:4|max:64']);
        foreach (['require_upper', 'require_lower', 'require_number', 'require_special'] as $k) {
            $d[$k] = $r->boolean($k);
        }
        PasswordPolicy::updateOrCreate(['user_id' => $r->user()->id], $d);
        ActivityLog::record('own_policy_updated', 'min '.$d['min_length'].' chars');

        return back()->with('ok', 'Your password policy was saved.');
    }

    public function destroy(Request $r)
    {
        PasswordPolicy::where('user_id', $r->user()->id)->delete();
        ActivityLog::record('own_policy_reset');

        return back()->with('ok', 'You are now using the default policy.');
    }
}
