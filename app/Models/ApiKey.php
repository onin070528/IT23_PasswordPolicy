<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    protected $guarded = [];

    protected $casts = ['last_used_at' => 'datetime', 'revoked_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Create a key; returns [model, plaintext]. The plaintext is shown only once. */
    public static function issue(string $name, ?int $userId = null): array
    {
        $plain = 'pg_'.Str::random(40);
        $key = static::create([
            'name' => $name,
            'user_id' => $userId,
            'key_hash' => hash('sha256', $plain),
            'prefix' => substr($plain, 0, 8),
        ]);

        return [$key, $plain];
    }

    public static function findByPlain(string $plain): ?self
    {
        return static::where('key_hash', hash('sha256', $plain))->whereNull('revoked_at')->first();
    }
}
