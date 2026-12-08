<?php

namespace App\Services;

use App\Models\PasswordPolicy;

class PasswordChecker
{
    private const COMMON = [
        'password', 'passw0rd', 'p@ssw0rd', 'pass', 'admin', 'administrator', 'root', 'user', 'guest', 'login',
        'welcome', 'letmein', 'qwerty', 'qwertyuiop', 'asdfghjkl', 'zxcvbnm', 'abc123', 'iloveyou', 'monkey',
        'dragon', 'football', 'baseball', 'master', 'sunshine', 'princess', 'superman', 'batman', 'shadow',
        'michael', 'jordan', 'trustno1', 'whatever', 'freedom', 'starwars', 'hello', 'secret', 'changeme',
        'default', 'test', 'student', 'school', 'teacher', 'umindanao', 'philippines', 'manila', 'mypassword',
        '123456', '1234567', '12345678', '123456789', '1234567890', '111111', '000000', '123123', '654321',
        '1q2w3e4r', '1qaz2wsx', 'qazwsx', 'zaq12wsx',
    ];

    private const SEQUENCES = ['0123456789', 'abcdefghijklmnopqrstuvwxyz', 'qwertyuiop', 'asdfghjkl', 'zxcvbnm'];

    public function __construct(private PwnedPasswords $pwned = new PwnedPasswords) {}

    /** Pass $checkBreaches on deliberate checks only, since it calls an external API. */
    public function check(string $pw, PasswordPolicy $p, bool $checkBreaches = false): array
    {
        $rules = [
            ['len', "At least {$p->min_length} characters", strlen($pw) >= $p->min_length, true],
            ['upper', 'An uppercase letter (A-Z)', (bool) preg_match('/[A-Z]/', $pw), $p->require_upper],
            ['lower', 'A lowercase letter (a-z)', (bool) preg_match('/[a-z]/', $pw), $p->require_lower],
            ['number', 'A number (0-9)', (bool) preg_match('/\d/', $pw), $p->require_number],
            ['special', 'A special character (!@#$...)', (bool) preg_match('/[^A-Za-z0-9]/', $pw), $p->require_special],
        ];

        $results = [];
        $violations = [];
        foreach ($rules as [$key, $label, $ok, $required]) {
            if (! $required) {
                continue;
            }
            $results[] = ['key' => $key, 'label' => $label, 'met' => $ok];
            if (! $ok) {
                $violations[] = $label;
            }
        }

        $common = $pw !== '' && $this->isCommon($pw);
        if ($common) {
            $violations[] = 'Common or easily guessed pattern';
        }

        // null means "not checked": the password is then judged on the local rules alone.
        $breachCount = $checkBreaches && $pw !== '' ? $this->pwned->breachCount($pw) : null;
        $breached = $breachCount === null ? null : $breachCount > 0;
        if ($breached) {
            $violations[] = 'Found in a known data breach';
        }

        // Score = length + character variety; capped low if the password is common or breached.
        $score = min(40, strlen($pw) * 3)
            + 15 * (preg_match('/[A-Z]/', $pw) + preg_match('/[a-z]/', $pw) + preg_match('/\d/', $pw) + preg_match('/[^A-Za-z0-9]/', $pw));
        if ($common || $breached) {
            $score = min($score, 15);
        }
        $score = $pw === '' ? 0 : min(100, $score);
        $strength = match (true) {
            $score < 35 => 'Weak',
            $score < 60 => 'Fair',
            $score < 85 => 'Good',
            default => 'Strong',
        };

        $tips = [];
        if ($violations) {
            $tips[] = 'Fix the unmet requirements listed above.';
        }
        if ($common) {
            $tips[] = 'Avoid common words, repeated characters, keyboard runs and simple sequences.';
        }
        if ($breached) {
            $tips[] = 'This password has been leaked before. Choose a different one and never reuse it.';
        }
        if (strlen($pw) < 12) {
            $tips[] = 'Use 12+ characters, or a passphrase of several random words.';
        }

        return [
            'rules' => $results,
            'common' => $common,
            'breached' => $breached,
            'score' => $score,
            'strength' => $strength,
            'compliant' => $pw !== '' && ! $violations,
            'violations' => $violations,
            'tips' => $tips,
        ];
    }

    /** Detects listed passwords, leetspeak variants, repeats, sequences, and a common word plus a few extra characters. */
    private function isCommon(string $pw): bool
    {
        $lower = strtolower($pw);
        // Undo leetspeak so "P@ssw0rd" and "Adm1n" are caught.
        $plain = strtr($lower, ['@' => 'a', '0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '$' => 's', '!' => 'i']);
        $stripped = preg_replace('/[^a-z]/', '', $plain); // letters only

        foreach ([$lower, $plain, $stripped] as $candidate) {
            if (in_array($candidate, self::COMMON, true)) {
                return true;
            }
        }
        foreach (self::COMMON as $word) {
            if (strlen($word) >= 5 && ! ctype_digit($word) && str_contains($plain, $word)
                && strlen($stripped) <= strlen($word) + 4) {
                return true;
            }
        }
        if (preg_match('/^(.)\1+$/', $pw) || preg_match('/^(.{1,3})\1{2,}$/', $pw)) {
            return true; // aaaa, abcabcabc
        }
        foreach (self::SEQUENCES as $seq) {
            for ($i = 0; $i + 4 <= strlen($seq); $i++) {
                $run = substr($seq, $i, 4);
                if (str_contains($lower, $run) || str_contains($lower, strrev($run))) {
                    return true;
                }
            }
        }

        return false;
    }
}
