<?php

namespace App\Console\Commands;

use App\Services\ClerkTokenVerifier;
use Illuminate\Console\Command;
use Throwable;

/**
 * Run once the Clerk account exists and .env is filled: checks the settings and
 * that Clerk's public keys can be fetched (CLAUDE.md section 3).
 */
class ClerkCheck extends Command
{
    protected $signature = 'clerk:check';

    protected $description = 'Check the Clerk settings in .env and fetch the JWKS used to verify tokens';

    public function handle(ClerkTokenVerifier $verifier): int
    {
        if ($verifier->issuer() === null) {
            $this->error('CLERK_ISSUER is empty. Set it to the Frontend API URL from the Clerk dashboard (API Keys).');

            return self::FAILURE;
        }

        $this->line('Issuer: '.$verifier->issuer());
        $this->line('JWKS:   '.$verifier->jwksUrl());

        $secretKey = config('services.clerk.secret_key');
        if (! is_string($secretKey) || $secretKey === '') {
            $this->warn('CLERK_SECRET_KEY is empty: token checks work, but creating or suspending accounts in Clerk will not.');
        }

        if ($verifier->authorizedParties() === []) {
            $this->warn('CLERK_AUTHORIZED_PARTIES is empty: tokens issued to the dashboard (with an azp claim) will be rejected.');
        }

        try {
            $keys = $verifier->freshKeys();
        } catch (Throwable $e) {
            $this->error('Could not fetch the JWKS: '.$e->getMessage());

            return self::FAILURE;
        }

        if ($keys === []) {
            $this->error('The JWKS has no usable RS256 keys.');

            return self::FAILURE;
        }

        $this->info(count($keys).' signing key(s) found: '.implode(', ', array_keys($keys)).'. Clerk is ready.');

        return self::SUCCESS;
    }
}
