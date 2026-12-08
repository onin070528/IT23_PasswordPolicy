<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PasswordPolicy extends Model
{
    protected $guarded = [];

    protected $casts = [
        'require_upper' => 'boolean', 'require_lower' => 'boolean',
        'require_number' => 'boolean', 'require_special' => 'boolean',
    ];

    /** The site default, managed by the administrator. */
    public static function current(): self
    {
        return static::whereNull('user_id')->first() ?? static::create([])->refresh();
    }

    /** The user's own policy, or the site default if they have not saved one. */
    public static function forUser(?int $userId): self
    {
        return ($userId ? static::where('user_id', $userId)->first() : null) ?? static::current();
    }
}
