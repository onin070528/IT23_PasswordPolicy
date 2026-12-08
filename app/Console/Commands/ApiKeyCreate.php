<?php

namespace App\Console\Commands;

use App\Models\ApiKey;
use Illuminate\Console\Command;

class ApiKeyCreate extends Command
{
    protected $signature = 'apikey:create {name : Name of the system that will use the key}';

    protected $description = 'Issue an API key for an external system (shown once)';

    public function handle(): int
    {
        [, $plain] = ApiKey::issue($this->argument('name'));
        $this->info('API key (copy it now, it cannot be shown again):');
        $this->line($plain);

        return self::SUCCESS;
    }
}
