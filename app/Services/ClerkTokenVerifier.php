<?php

namespace App\Services;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * Verifies Clerk session tokens (CLAUDE.md section 3, NFR-03):
 * RS256 signature against Clerk's JWKS (cached), exp/nbf with a small clock
 * leeway, iss, and azp when present. Returns the Clerk user id (`sub`).
 *
 * The role and location never come from the token: callers look the user up in
 * the users table by this id (USR-09).
 */
class ClerkTokenVerifier
{
    /** Allowed clock difference between Clerk and this server, in seconds. */
    public const LEEWAY_SECONDS = 5;

    private const CACHE_KEY = 'clerk.jwks';

    private const CACHE_TTL_SECONDS = 3600;

    /** An unknown kid refreshes the key set at most once per this many seconds (key rotation). */
    private const MIN_REFRESH_INTERVAL_SECONDS = 60;

    public function __construct(private readonly Cache $cache, private readonly Http $http) {}

    /**
     * @throws AuthenticationException when the token is missing, invalid, expired or not ours
     */
    public function verify(string $jwt): string
    {
        $issuer = $this->issuer();
        if ($issuer === null) {
            Log::warning('Clerk is not configured (CLERK_ISSUER is empty); every authenticated request is rejected.');

            throw new AuthenticationException;
        }

        try {
            $keys = $this->keys();
            if (! array_key_exists($this->keyId($jwt), $keys)) {
                $keys = $this->refreshedKeys() ?? $keys;
            }

            JWT::$leeway = self::LEEWAY_SECONDS;
            $claims = (array) JWT::decode($jwt, $keys);
        } catch (HttpException $e) {
            throw $e;
        } catch (Throwable) {
            throw new AuthenticationException;
        }

        $azp = $claims['azp'] ?? null;
        $subject = $claims['sub'] ?? null;

        // azp is absent from native mobile tokens; when present it must be an allowed origin.
        $azpAllowed = $azp === null || in_array($azp, $this->authorizedParties(), true);

        if (($claims['iss'] ?? null) !== $issuer || ! $azpAllowed || ! is_string($subject) || $subject === '') {
            throw new AuthenticationException;
        }

        return $subject;
    }

    public function issuer(): ?string
    {
        $issuer = config('services.clerk.issuer');

        return is_string($issuer) && $issuer !== '' ? rtrim($issuer, '/') : null;
    }

    public function jwksUrl(): ?string
    {
        $url = config('services.clerk.jwks_url');
        if (is_string($url) && $url !== '') {
            return $url;
        }

        $issuer = $this->issuer();

        return $issuer === null ? null : $issuer.'/.well-known/jwks.json';
    }

    /** @return list<string> */
    public function authorizedParties(): array
    {
        $parties = config('services.clerk.authorized_parties');

        return is_array($parties) ? array_values(array_filter($parties, 'is_string')) : [];
    }

    /**
     * Clerk's public keys by kid, from the cache or fetched once.
     *
     * @return array<string, Key>
     */
    public function keys(): array
    {
        $cached = $this->cache->get(self::CACHE_KEY);

        $jwks = is_array($cached) && is_array($cached['jwks'] ?? null) ? $cached['jwks'] : $this->fetchAndCache();

        return JWK::parseKeySet($jwks, 'RS256');
    }

    /**
     * Fetches the key set from Clerk, ignoring the cache.
     *
     * @return array<string, Key>
     */
    public function freshKeys(): array
    {
        return JWK::parseKeySet($this->fetchAndCache(), 'RS256');
    }

    /** @return array<string, Key>|null null when the keys were refreshed too recently */
    private function refreshedKeys(): ?array
    {
        $cached = $this->cache->get(self::CACHE_KEY);
        $fetchedAt = is_array($cached) && is_int($cached['fetched_at'] ?? null) ? $cached['fetched_at'] : 0;

        if (now()->getTimestamp() - $fetchedAt < self::MIN_REFRESH_INTERVAL_SECONDS) {
            return null;
        }

        return $this->freshKeys();
    }

    /** @return array<mixed> */
    private function fetchAndCache(): array
    {
        $url = $this->jwksUrl();
        if ($url === null) {
            throw new RuntimeException('Clerk JWKS URL is not configured.');
        }

        try {
            $jwks = $this->http->timeout(5)->acceptJson()->get($url)->throw()->json();
        } catch (Throwable $e) {
            Log::error('Could not fetch the Clerk JWKS.', ['url' => $url, 'error' => $e->getMessage()]);

            // Clerk unreachable is our problem, not an invalid token: do not log the user out.
            throw new HttpException(503, 'Clerk JWKS unavailable', $e);
        }

        if (! is_array($jwks) || ! is_array($jwks['keys'] ?? null)) {
            throw new HttpException(503, 'Clerk JWKS response has no keys');
        }

        $this->cache->put(self::CACHE_KEY, ['jwks' => $jwks, 'fetched_at' => now()->getTimestamp()], self::CACHE_TTL_SECONDS);

        return $jwks;
    }

    private function keyId(string $jwt): string
    {
        $header = JWT::jsonDecode(JWT::urlsafeB64Decode(explode('.', $jwt)[0]));
        $kid = is_object($header) ? ($header->kid ?? null) : null;

        return is_string($kid) ? $kid : '';
    }
}
