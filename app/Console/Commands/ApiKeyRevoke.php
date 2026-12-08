<?php

namespace App\Console\Commands;

use App\Models\ApiKey;
use Illuminate\Console\Command;

class ApiKeyRevoke extends Command
{
    protected $signature = 'apikey:revoke {prefix : The key prefix, e.g. pg_AbCd1}';

    protected $description = 'Revoke an API key by its prefix';

    public function handle(): int
    {
        $n = ApiKey::where('prefix', $this->argument('prefix'))->whereNull('revoked_at')->update(['revoked_at' => now()]);
        $this->info("Revoked $n key(s).");

        return self::SUCCESS;
    }
}
