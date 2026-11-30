<?php

use App\Exceptions\BusinessRuleException;
use App\Exceptions\ErrorCode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Every API error has the same shape: { message (Arabic), code, errors } — CLAUDE.md §4.
| Throwaway routes under /api/test raise each kind of failure.
*/

beforeEach(function () {
    Route::prefix('api/test')->group(function () {
        Route::get('unauthenticated', fn () => throw new AuthenticationException);
        Route::get('forbidden', fn () => throw new AuthorizationException);
        Route::get('model-missing', fn () => throw (new ModelNotFoundException)->setModel('App\\Models\\Invoice', [42]));
        Route::get('conflict', fn () => throw new BusinessRuleException(
            ErrorCode::NegativeStockConfirmationRequired,
            errors: ['items' => [['variant_id' => 7, 'shortage_pieces' => 12]]],
        ));
        Route::get('business-rule', fn () => throw new BusinessRuleException(ErrorCode::WarehouseStockInsufficient));
        Route::post('validated', fn (Request $request) => $request->validate([
            'name' => ['required', 'string'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]));
        Route::get('throttled', fn () => throw new ThrottleRequestsException(headers: ['Retry-After' => '30']));
        Route::get('crash', fn () => throw new RuntimeException('secret internal detail'));
    });
});

it('returns 401 UNAUTHENTICATED', function () {
    $this->getJson('/api/test/unauthenticated')
        ->assertStatus(401)
        ->assertExactJson(['message' => 'يجب تسجيل الدخول للمتابعة.', 'code' => 'UNAUTHENTICATED', 'errors' => []]);
});

it('returns 403 FORBIDDEN for a denied authorization', function () {
    $this->getJson('/api/test/forbidden')
        ->assertStatus(403)
        ->assertJsonPath('code', 'FORBIDDEN')
        ->assertJsonPath('message', 'ليس لديك صلاحية لتنفيذ هذا الإجراء.');
});

it('returns 404 NOT_FOUND without revealing the model or id', function () {
    $response = $this->getJson('/api/test/model-missing')
        ->assertStatus(404)
        ->assertExactJson(['message' => 'العنصر المطلوب غير موجود.', 'code' => 'NOT_FOUND', 'errors' => []]);

    expect($response->getContent())->not->toContain('Invoice')->not->toContain('42');
});

it('returns 404 NOT_FOUND for an unknown route', function () {
    $this->getJson('/api/v1/does-not-exist')
        ->assertStatus(404)
        ->assertJsonPath('code', 'NOT_FOUND');
});

it('returns 405 METHOD_NOT_ALLOWED for a wrong verb', function () {
    $this->postJson('/api/v1/health')
        ->assertStatus(405)
        ->assertJsonPath('code', 'METHOD_NOT_ALLOWED');
});

it('returns 409 with details for a confirmation-required business rule', function () {
    $this->getJson('/api/test/conflict')
        ->assertStatus(409)
        ->assertExactJson([
            'message' => 'رصيد المحل لا يكفي لبعض الأصناف. أكّد البيع بلا رصيد للمتابعة.',
            'code' => 'NEGATIVE_STOCK_CONFIRMATION_REQUIRED',
            'errors' => ['items' => [['variant_id' => 7, 'shortage_pieces' => 12]]],
        ]);
});

it('returns 422 for a broken business rule', function () {
    $this->getJson('/api/test/business-rule')
        ->assertStatus(422)
        ->assertExactJson(['message' => 'رصيد المستودع لا يكفي لهذه العملية.', 'code' => 'WAREHOUSE_STOCK_INSUFFICIENT', 'errors' => []]);
});

it('returns 422 VALIDATION_FAILED with Arabic field messages', function () {
    $this->postJson('/api/test/validated', ['quantity' => 0])
        ->assertStatus(422)
        ->assertExactJson([
            'message' => 'البيانات المدخلة غير صحيحة.',
            'code' => 'VALIDATION_FAILED',
            'errors' => [
                'name' => ['حقل الاسم مطلوب.'],
                'quantity' => ['حقل الكمية يجب أن يكون 1 على الأقل.'],
            ],
        ]);
});

it('returns 429 TOO_MANY_REQUESTS and keeps the Retry-After header', function () {
    $this->getJson('/api/test/throttled')
        ->assertStatus(429)
        ->assertHeader('Retry-After', '30')
        ->assertJsonPath('code', 'TOO_MANY_REQUESTS');
});

it('returns 500 SERVER_ERROR without internal details when debug is off', function () {
    config(['app.debug' => false]);

    $response = $this->getJson('/api/test/crash')
        ->assertStatus(500)
        ->assertExactJson(['message' => 'حدث خطأ غير متوقع. حاول مرة أخرى.', 'code' => 'SERVER_ERROR', 'errors' => []]);

    expect($response->getContent())->not->toContain('secret internal detail');
});

it('adds debug details to a 500 only when debug is on', function () {
    config(['app.debug' => true]);

    $this->getJson('/api/test/crash')
        ->assertStatus(500)
        ->assertJsonPath('code', 'SERVER_ERROR')
        ->assertJsonPath('debug.exception', RuntimeException::class);
});

it('sends errors as a JSON object even when empty', function () {
    $content = $this->getJson('/api/test/unauthenticated')->getContent();

    expect($content)->toContain('"errors":{}');
});

it('has an Arabic message and a valid status for every error code', function (ErrorCode $code) {
    expect($code->message())->not->toBeEmpty()
        ->and($code->status())->toBeGreaterThanOrEqual(400)->toBeLessThan(600);
})->with(ErrorCode::cases());

it('covers every Laravel validation rule in the Arabic messages', function () {
    $english = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');
    $arabic = require lang_path('ar/validation.php');

    $keys = fn (array $lines): array => collect($lines)->except(['custom', 'attributes'])
        ->flatMap(fn ($value, $key) => is_array($value)
            ? collect($value)->keys()->map(fn ($sub) => "$key.$sub")
            : [$key])
        ->sort()->values()->all();

    expect($keys($arabic))->toBe($keys($english));
});
