<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use stdClass;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Turns every exception raised under /api into the single error shape the
 * frontend teams rely on (CLAUDE.md §4):
 *
 *     { "message": "<Arabic, ready to display>", "code": "<ErrorCode>", "errors": { ... } }
 *
 * Runs after Laravel's own preparation, so a missing model or a denied policy
 * arrives here as a 404 / 403 HTTP exception. A 404 never reveals whether the
 * record exists elsewhere (e.g. in another shop).
 */
class ApiExceptionRenderer
{
    public function render(Throwable $e): JsonResponse
    {
        if ($e instanceof BusinessRuleException) {
            return $this->respond($e->errorCode, $e->httpStatus(), $e->getMessage(), $e->errors);
        }

        if ($e instanceof ValidationException) {
            return $this->respond(ErrorCode::ValidationFailed, 422, null, $e->errors());
        }

        if ($e instanceof AuthenticationException) {
            return $this->respond(ErrorCode::Unauthenticated, 401);
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();

            return $this->respond(ErrorCode::forStatus($status), $status, headers: $e->getHeaders());
        }

        return $this->respond(ErrorCode::ServerError, 500, debug: $this->debugInfo($e));
    }

    /**
     * @param  array<array-key, mixed>  $errors
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>|null  $debug
     */
    private function respond(
        ErrorCode $code,
        int $status,
        ?string $message = null,
        array $errors = [],
        array $headers = [],
        ?array $debug = null,
    ): JsonResponse {
        $body = [
            'message' => $message ?? $code->message(),
            'code' => $code->value,
            // Always an object, so the frontend can read errors.<field> without a type check.
            'errors' => $errors === [] ? new stdClass : $errors,
        ];

        if ($debug !== null) {
            $body['debug'] = $debug;
        }

        return new JsonResponse($body, $status, $headers, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Details of an unexpected error, only while APP_DEBUG is on (never in production).
     *
     * @return array<string, mixed>|null
     */
    private function debugInfo(Throwable $e): ?array
    {
        if (! config('app.debug')) {
            return null;
        }

        return [
            'exception' => $e::class,
            'message' => $e->getMessage(),
            'file' => $e->getFile().':'.$e->getLine(),
        ];
    }
}
