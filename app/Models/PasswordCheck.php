<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PasswordCheck extends Model
{
    protected $guarded = [];

    protected $casts = ['violations' => 'array', 'compliant' => 'boolean', 'common' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
