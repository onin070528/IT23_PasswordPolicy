<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PwnedPasswords
{
    /**
     * How many times the password appears in known data breaches (Have I Been Pwned).
     * Only the first 5 characters of its SHA-1 hash leave this server.
     * Returns null when the check is disabled or the service cannot be reached.
     */
    public function breachCount(string $password): ?int
    {
        if (! config('services.pwned_passwords.enabled')) {
            return null;
        }

        $hash = strtoupper(sha1($password));

        try {
            $response = Http::timeout(3)
                ->withHeaders(['Add-Padding' => 'true'])
                ->get(config('services.pwned_passwords.url').'/range/'.substr($hash, 0, 5));
        } catch (ConnectionException $e) {
            report($e);

            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        // Each line is "<remaining 35 hash characters>:<count>".
        return preg_match('/^'.substr($hash, 5).':(\d+)/m', $response->body(), $match) ? (int) $match[1] : 0;
    }
}
