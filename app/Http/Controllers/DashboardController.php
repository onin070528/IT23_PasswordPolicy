<?php

namespace App\Http\Controllers;

use App\Models\ApiKey;
use App\Models\PasswordCheck;
use App\Models\PasswordPolicy;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // Admin sees the whole system; a regular user sees their own and their systems' checks.
    public function index(Request $r)
    {
        $admin = $r->user()->role === 'admin';
        $q = fn () => PasswordCheck::query()->when(! $admin, fn ($x) => $x->where(fn ($own) => $own
            ->where('user_id', $r->user()->id)
            ->orWhereIn('api_key_id', ApiKey::where('user_id', $r->user()->id)->select('id'))));

        $total = $q()->count();
        $compliant = $q()->where('compliant', true)->count();

        // Policy violation detection: count each violated rule.
        $violationTypes = [];
        foreach ($q()->where('compliant', false)->pluck('violations') as $list) {
            foreach ($list as $v) {
                $violationTypes[$v] = ($violationTypes[$v] ?? 0) + 1;
            }
        }
        arsort($violationTypes);

        return view('dashboard', [
            'admin' => $admin,
            'policy' => $admin ? PasswordPolicy::current() : PasswordPolicy::forUser($r->user()->id),
            'total' => $total,
            'compliant' => $compliant,
            'common' => $q()->where('common', true)->count(),
            'avg' => (int) round($q()->avg('score') ?? 0),
            'byStrength' => $q()->selectRaw('strength, count(*) as n')->groupBy('strength')->pluck('n', 'strength'),
            'violationTypes' => $violationTypes,
            'alerts' => $q()->with('user')
                ->where(fn ($x) => $x->where('compliant', false)->orWhere('strength', 'Weak'))
                ->latest()->take(8)->get(),
            'logs' => $q()->with('user')->latest()->take(10)->get(),
        ]);
    }
}
