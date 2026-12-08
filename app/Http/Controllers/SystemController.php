<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ApiKey;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SystemController extends Controller
{
    private const MAX_ACTIVE_PER_USER = 5;

    // Users manage their own systems; administrators can see and revoke all of them.
    public function index(Request $r)
    {
        $user = $r->user();

        return view('systems', [
            'systems' => ApiKey::with('user')
                ->when($user->role !== 'admin', fn ($q) => $q->where('user_id', $user->id))
                ->latest('id')->get(),
        ]);
    }

    public function store(Request $r)
    {
        $name = $r->validate(['name' => 'required|string|max:100'])['name'];
        $userId = $r->user()->id;

        // Reports group checks by name, so a name stays with whoever used it first.
        $taken = ApiKey::where('name', $name)
            ->where(fn ($q) => $q->whereNull('revoked_at')->orWhereNull('user_id')->orWhere('user_id', '!=', $userId))
            ->exists();
        if ($taken) {
            throw ValidationException::withMessages(['name' => 'This system name is already taken.']);
        }
        if (ApiKey::where('user_id', $userId)->whereNull('revoked_at')->count() >= self::MAX_ACTIVE_PER_USER) {
            throw ValidationException::withMessages(['name' => 'You can have up to '.self::MAX_ACTIVE_PER_USER.' active systems. Revoke one first.']);
        }

        [, $plain] = ApiKey::issue($name, $userId);
        ActivityLog::record('system_registered', $name);

        // Flashed so the key is displayed on the next page only.
        return back()->with('newKey', $plain)->with('ok', "{$name} registered.");
    }

    public function destroy(Request $r, ApiKey $apiKey)
    {
        abort_unless($r->user()->role === 'admin' || $apiKey->user_id === $r->user()->id, 403);

        if (! $apiKey->revoked_at) {
            $apiKey->update(['revoked_at' => now()]);
            ActivityLog::record('system_revoked', $apiKey->name);
        }

        return back()->with('ok', "{$apiKey->name} can no longer connect.");
    }
}
