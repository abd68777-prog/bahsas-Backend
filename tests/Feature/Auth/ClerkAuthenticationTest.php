<?php

use App\Enums\LocationType;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

/*
| Notion task 12: VerifyClerkToken + EnsureActiveUser
| [USR-09, NFR-03, NFR-04, BR-09].
*/

beforeEach(function () {
    Route::prefix('api/test')->group(function () {
        Route::middleware(['clerk', 'active'])->get('me', fn (Request $request) => [
            'id' => $request->user()?->id,
            'role' => $request->user()?->role->value,
            'location_id' => $request->user()?->location_id,
        ]);

        // What POST /v1/me/register will see: a verified token, maybe no user yet.
        Route::middleware('clerk')->get('token-only', fn (Request $request) => [
            'clerk_user_id' => $request->attributes->get('clerk_user_id'),
            'has_user' => $request->user() !== null,
        ]);
    });
});

function registeredUser(array $attributes = []): User
{
    return User::factory()->customer()->create(['clerk_user_id' => 'user_registered', ...$attributes]);
}

it('accepts a valid token and takes the user from the users table', function () {
    $user = $this->actingAsRole(Role::Customer);

    $this->getJson('/api/test/me')
        ->assertOk()
        ->assertExactJson(['id' => $user->id, 'role' => 'customer', 'location_id' => null]);
});

it('ignores any role or location claimed in the token (USR-09)', function () {
    $user = registeredUser();
    $this->fakeClerkJwks();

    $token = $this->clerkToken([
        'sub' => $user->clerk_user_id,
        'role' => 'owner',
        'location_id' => 99,
        'public_metadata' => ['role' => 'owner'],
    ]);

    $this->withToken($token)->getJson('/api/test/me')
        ->assertOk()
        ->assertJson(['role' => 'customer', 'location_id' => null]);
});

it('rejects a request without a token with 401', function () {
    $this->getJson('/api/test/me')->assertUnauthorized()->assertJson(['code' => 'UNAUTHENTICATED']);
});

it('rejects an invalid token with 401', function (string $token) {
    registeredUser();
    $this->fakeClerkJwks();

    $this->withToken($token)->getJson('/api/test/me')
        ->assertUnauthorized()
        ->assertJson(['code' => 'UNAUTHENTICATED']);
})->with([
    'expired' => fn () => $this->clerkToken(['sub' => 'user_registered', 'iat' => time() - 120, 'nbf' => time() - 120, 'exp' => time() - 30]),
    'not yet valid' => fn () => $this->clerkToken(['sub' => 'user_registered', 'nbf' => time() + 60]),
    'signed with another key' => fn () => $this->clerkToken(['sub' => 'user_registered'], key: 'other'),
    'unknown kid' => fn () => $this->clerkToken(['sub' => 'user_registered'], key: 'other', kid: 'unknown-key'),
    'wrong issuer' => fn () => $this->clerkToken(['sub' => 'user_registered', 'iss' => 'https://evil.example.com']),
    'azp not allowed' => fn () => $this->clerkToken(['sub' => 'user_registered', 'azp' => 'https://evil.example.com']),
    'no subject' => fn () => $this->clerkToken(['sub' => null]),
    'malformed' => fn () => 'not-a-jwt',
    'HS256 instead of RS256' => fn () => JWT::encode(
        ['iss' => 'https://clerk.bahsas.test', 'sub' => 'user_registered', 'exp' => time() + 60],
        'a-guessed-shared-secret-of-32-bytes-or-more',
        'HS256',
        'test-key-1',
    ),
    'alg none' => fn () => JWT::urlsafeB64Encode('{"alg":"none","kid":"test-key-1"}').'.'
        .JWT::urlsafeB64Encode((string) json_encode(['iss' => 'https://clerk.bahsas.test', 'sub' => 'user_registered', 'exp' => time() + 60])).'.',
]);

it('accepts a token without azp (native mobile tokens)', function () {
    $user = registeredUser();
    $this->fakeClerkJwks();

    $this->withToken($this->clerkToken(['sub' => $user->clerk_user_id, 'azp' => null]))
        ->getJson('/api/test/me')
        ->assertOk();
});

it('tolerates a small clock difference with Clerk', function () {
    $user = registeredUser();
    $this->fakeClerkJwks();

    $this->withToken($this->clerkToken(['sub' => $user->clerk_user_id, 'exp' => time() - 2]))
        ->getJson('/api/test/me')
        ->assertOk();
});

it('rejects a suspended account with 403 ACCOUNT_SUSPENDED (USR-02)', function () {
    $user = $this->actingAsRole(Role::ShopOwner);
    $user->update(['status' => UserStatus::Suspended]);

    $this->getJson('/api/test/me')
        ->assertForbidden()
        ->assertJson(['code' => 'ACCOUNT_SUSPENDED', 'message' => 'تم إيقاف حسابك. تواصل مع الإدارة.']);
});

it('rejects a valid token with no users row with 403 ACCOUNT_NOT_REGISTERED', function () {
    $this->fakeClerkJwks();

    $this->withToken($this->clerkToken(['sub' => 'user_not_registered']))
        ->getJson('/api/test/me')
        ->assertForbidden()
        ->assertJson(['code' => 'ACCOUNT_NOT_REGISTERED']);
});

it('lets a valid token through without a users row on token-only routes (for /me/register)', function () {
    $this->fakeClerkJwks();

    $this->withToken($this->clerkToken(['sub' => 'user_new_customer']))
        ->getJson('/api/test/token-only')
        ->assertOk()
        ->assertExactJson(['clerk_user_id' => 'user_new_customer', 'has_user' => false]);
});

it('caches the JWKS between requests', function () {
    $this->actingAsRole(Role::Admin);

    $this->getJson('/api/test/me')->assertOk();
    $this->getJson('/api/test/me')->assertOk();

    Http::assertSentCount(1);
});

it('derives the JWKS URL from the issuer when CLERK_JWKS_URL is empty', function () {
    $this->actingAsRole(Role::Admin);

    $this->getJson('/api/test/me')->assertOk();

    Http::assertSent(fn (ClientRequest $request) => $request->url() === 'https://clerk.bahsas.test/.well-known/jwks.json');
});

it('refetches the JWKS once when Clerk rotates its keys', function () {
    $user = registeredUser();
    Http::preventStrayRequests();
    Http::fake([$this->clerkJwksUrl() => Http::sequence()
        ->push(['keys' => [$this->clerkJwk('test-key-1')]])
        ->push(['keys' => [$this->clerkJwk('test-key-1'), $this->clerkJwk('rotated-key', 'other')]]),
    ]);

    $this->withToken($this->clerkToken(['sub' => $user->clerk_user_id]))->getJson('/api/test/me')->assertOk();

    $this->travel(2)->minutes();
    $this->withToken($this->clerkToken(['sub' => $user->clerk_user_id], key: 'other', kid: 'rotated-key'))
        ->getJson('/api/test/me')
        ->assertOk();

    Http::assertSentCount(2);
});

it('does not hammer Clerk with refetches for unknown key ids', function () {
    registeredUser();
    $this->fakeClerkJwks();

    foreach (range(1, 3) as $attempt) {
        $this->withToken($this->clerkToken(['sub' => 'user_registered'], key: 'other', kid: "random-{$attempt}"))
            ->getJson('/api/test/me')
            ->assertUnauthorized();
    }

    Http::assertSentCount(1);
});

it('answers 503, not 401, when Clerk cannot be reached', function () {
    registeredUser();
    Http::fake([$this->clerkJwksUrl() => Http::response('down', 500)]);

    $this->withToken($this->clerkToken(['sub' => 'user_registered']))
        ->getJson('/api/test/me')
        ->assertServiceUnavailable();
});

it('rejects every token with 401, not 500, while Clerk is not configured', function () {
    config(['services.clerk.issuer' => null]);
    registeredUser();

    $this->withToken($this->clerkToken(['sub' => 'user_registered']))
        ->getJson('/api/test/me')
        ->assertUnauthorized();
});

it('gives actingAsRole a location that matches the role', function (Role $role, ?LocationType $type) {
    $user = $this->actingAsRole($role);

    $this->getJson('/api/test/me')->assertOk()->assertJson(['role' => $role->value]);
    expect($user->location?->type)->toBe($type);
})->with([
    [Role::Owner, null],
    [Role::Admin, null],
    [Role::WarehouseManager, LocationType::Warehouse],
    [Role::WarehouseWorker, LocationType::Warehouse],
    [Role::ShopOwner, LocationType::Shop],
    [Role::SalesRep, null],
    [Role::Customer, null],
]);

it('reports a ready Clerk setup with clerk:check', function () {
    $this->fakeClerkJwks();

    $this->artisan('clerk:check')
        ->expectsOutputToContain('Clerk is ready')
        ->assertSuccessful();
});

it('fails clerk:check with a clear message when Clerk is not configured', function () {
    config(['services.clerk.issuer' => null]);

    $this->artisan('clerk:check')
        ->expectsOutputToContain('CLERK_ISSUER is empty')
        ->assertFailed();
});
