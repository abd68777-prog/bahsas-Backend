<?php

namespace Tests\Support;

use App\Enums\Role;
use App\Models\Location;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Real Clerk-shaped tokens for tests, signed with a test-only RSA key
 * (tests/Fixtures, not a secret). Requests go through the real VerifyClerkToken
 * middleware; only Clerk's JWKS endpoint is faked, so no call ever reaches
 * Clerk (CLAUDE.md section 10).
 */
trait ClerkTokens
{
    protected string $clerkIssuer = 'https://clerk.bahsas.test';

    protected string $clerkKeyId = 'test-key-1';

    protected string $clerkDashboardOrigin = 'https://dashboard.bahsas.test';

    protected function configureClerk(): void
    {
        config([
            'services.clerk.issuer' => $this->clerkIssuer,
            'services.clerk.jwks_url' => null,
            'services.clerk.secret_key' => 'sk_test_fake',
            'services.clerk.authorized_parties' => [$this->clerkDashboardOrigin],
        ]);
    }

    protected function clerkJwksUrl(): string
    {
        return $this->clerkIssuer.'/.well-known/jwks.json';
    }

    protected function clerkPrivateKey(string $name = 'test'): string
    {
        return (string) file_get_contents(dirname(__DIR__)."/Fixtures/clerk-{$name}-private.pem");
    }

    /** @return array<string, string> The public JWK of a fixture key. */
    protected function clerkJwk(string $kid, string $name = 'test'): array
    {
        $key = openssl_pkey_get_private($this->clerkPrivateKey($name));
        $details = $key === false ? false : openssl_pkey_get_details($key);
        if ($details === false) {
            throw new \RuntimeException("Cannot read the {$name} test key.");
        }

        return [
            'kty' => 'RSA',
            'kid' => $kid,
            'use' => 'sig',
            'alg' => 'RS256',
            'n' => JWT::urlsafeB64Encode($details['rsa']['n']),
            'e' => JWT::urlsafeB64Encode($details['rsa']['e']),
        ];
    }

    /** Fakes Clerk's JWKS endpoint with the test key. */
    protected function fakeClerkJwks(): void
    {
        Http::preventStrayRequests();
        Http::fake([$this->clerkJwksUrl() => Http::response(['keys' => [$this->clerkJwk($this->clerkKeyId)]])]);
    }

    /**
     * A signed session token. Pass a claim as null to leave it out.
     *
     * @param  array<string, mixed>  $claims
     */
    protected function clerkToken(array $claims = [], string $key = 'test', ?string $kid = null): string
    {
        $now = time();
        $payload = array_filter([
            'iss' => $this->clerkIssuer,
            'sub' => 'user_'.Str::random(24),
            'azp' => $this->clerkDashboardOrigin,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + 60,
            ...$claims,
        ], fn ($value) => $value !== null);

        return JWT::encode($payload, $this->clerkPrivateKey($key), 'RS256', $kid ?? $this->clerkKeyId);
    }

    /**
     * Creates a user with the role (and a matching location for location-bound
     * roles) and sends its Clerk token with every following request.
     */
    protected function actingAsRole(Role $role, ?Location $location = null): User
    {
        $location ??= match ($role) {
            Role::WarehouseManager, Role::WarehouseWorker => Location::factory()->warehouse()->create(),
            Role::ShopOwner => Location::factory()->shop()->create(),
            default => null,
        };

        $user = User::factory()->create([
            'role' => $role,
            'location_id' => $location?->id,
            'clerk_user_id' => 'user_'.Str::random(24),
        ]);

        $this->fakeClerkJwks();
        $this->withToken($this->clerkToken(['sub' => $user->clerk_user_id]));

        return $user;
    }
}
