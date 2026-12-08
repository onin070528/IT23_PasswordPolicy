<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PasswordCheck;
use App\Models\PasswordPolicy;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function policy()
    {
        return view('policy', ['policy' => PasswordPolicy::current(), 'action' => '/admin/policy', 'title' => 'Default Password Policy']);
    }

    public function updatePolicy(Request $r)
    {
        $d = $r->validate(['min_length' => 'required|integer|min:4|max:64']);
        foreach (['require_upper', 'require_lower', 'require_number', 'require_special'] as $k) {
            $d[$k] = $r->boolean($k);
        }
        PasswordPolicy::current()->update($d);
        ActivityLog::record('policy_updated', 'min '.$d['min_length'].' chars');

        return back()->with('ok', 'Password policy updated.');
    }

    public function users()
    {
        return view('admin.users', ['users' => User::withCount('checks')->orderBy('id')->get()]);
    }

    public function updateRole(Request $r, User $user)
    {
        abort_if($user->id === $r->user()->id, 403, 'You cannot change your own role.');
        $role = $r->validate(['role' => 'required|in:admin,user'])['role'];
        $user->update(['role' => $role]);
        ActivityLog::record('role_changed', "{$user->email} -> {$role}");

        return back()->with('ok', 'Role updated.');
    }

    public function destroyUser(Request $r, User $user)
    {
        abort_if($user->id === $r->user()->id, 403, 'You cannot delete yourself.');
        ActivityLog::record('user_removed', $user->email);
        $user->delete();

        return back()->with('ok', 'User removed.');
    }

    public function logs()
    {
        return view('admin.logs', ['logs' => ActivityLog::with('user')->latest()->paginate(25)]);
    }

    public function reports()
    {
        $rows = User::withCount([
            'checks',
            'checks as compliant_count' => fn ($q) => $q->where('compliant', true),
            'checks as weak_count' => fn ($q) => $q->where('strength', 'Weak'),
        ])->withAvg('checks', 'score')->orderBy('name')->get();

        $external = PasswordCheck::whereNotNull('source')
            ->selectRaw('source, user_ref, count(*) as checks, sum(case when compliant then 1 else 0 end) as compliant, sum(case when strength = \'Weak\' then 1 else 0 end) as weak, avg(score) as avg_score, max(created_at) as last_at')
            ->groupBy('source', 'user_ref')->orderByDesc('last_at')->get();

        return view('admin.reports', [
            'external' => $external,
            'rows' => $rows,
            'total' => PasswordCheck::count(),
            'compliant' => PasswordCheck::where('compliant', true)->count(),
        ]);
    }

    public function reportsCsv()
    {
        $rows = User::withCount([
            'checks',
            'checks as compliant_count' => fn ($q) => $q->where('compliant', true),
            'checks as weak_count' => fn ($q) => $q->where('strength', 'Weak'),
        ])->withAvg('checks', 'score')->orderBy('name')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Email', 'Role', 'Checks', 'Compliant', 'Compliance %', 'Weak', 'Avg score']);
            foreach ($rows as $u) {
                $pct = $u->checks_count ? round($u->compliant_count / $u->checks_count * 100) : 0;
                fputcsv($out, [$u->name, $u->email, $u->role, $u->checks_count, $u->compliant_count, $pct, $u->weak_count, round($u->checks_avg_score ?? 0)]);
            }
            fclose($out);
        }, 'password-compliance-report.csv', ['Content-Type' => 'text/csv']);
    }
}
