<?php

namespace App\Exceptions;

/**
 * Stable machine-readable error codes returned in every API error as `code`
 * (CLAUDE.md §4). The frontend teams build on these values: never rename one,
 * only add. Each case carries a ready-to-display Arabic message and its HTTP status.
 *
 * Business-rule codes are added with the feature that raises them.
 */
enum ErrorCode: string
{
    // Generic HTTP errors.
    case BadRequest = 'BAD_REQUEST';
    case Unauthenticated = 'UNAUTHENTICATED';
    case Forbidden = 'FORBIDDEN';
    case NotFound = 'NOT_FOUND';
    case MethodNotAllowed = 'METHOD_NOT_ALLOWED';
    case Conflict = 'CONFLICT';
    case ValidationFailed = 'VALIDATION_FAILED';
    case TooManyRequests = 'TOO_MANY_REQUESTS';
    case ServerError = 'SERVER_ERROR';

    // Accounts (CLAUDE.md section 3).
    /** Valid Clerk token, but no users row yet: the app should call POST /v1/me/register [USR-03]. */
    case AccountNotRegistered = 'ACCOUNT_NOT_REGISTERED';

    /** The account is suspended or deleted [USR-02, USR-07]. */
    case AccountSuspended = 'ACCOUNT_SUSPENDED';

    // Business rules named in CLAUDE.md.
    /** Warehouse stock never goes below zero [BR-04, INV-10, TRF-07]. */
    case WarehouseStockInsufficient = 'WAREHOUSE_STOCK_INSUFFICIENT';

    /** Shop stock would go negative; the invoice needs confirm_negative_stock [INV-04]. */
    case NegativeStockConfirmationRequired = 'NEGATIVE_STOCK_CONFIRMATION_REQUIRED';

    public function message(): string
    {
        return match ($this) {
            self::BadRequest => 'الطلب غير صالح.',
            self::Unauthenticated => 'يجب تسجيل الدخول للمتابعة.',
            self::Forbidden => 'ليس لديك صلاحية لتنفيذ هذا الإجراء.',
            self::NotFound => 'العنصر المطلوب غير موجود.',
            self::MethodNotAllowed => 'هذه العملية غير مدعومة على هذا المسار.',
            self::Conflict => 'تعارض مع الحالة الحالية. حدّث الصفحة وحاول مجددًا.',
            self::ValidationFailed => 'البيانات المدخلة غير صحيحة.',
            self::TooManyRequests => 'طلبات كثيرة خلال وقت قصير. حاول بعد قليل.',
            self::ServerError => 'حدث خطأ غير متوقع. حاول مرة أخرى.',
            self::AccountNotRegistered => 'أكمل تسجيل حسابك أولًا.',
            self::AccountSuspended => 'تم إيقاف حسابك. تواصل مع الإدارة.',
            self::WarehouseStockInsufficient => 'رصيد المستودع لا يكفي لهذه العملية.',
            self::NegativeStockConfirmationRequired => 'رصيد المحل لا يكفي لبعض الأصناف. أكّد البيع بلا رصيد للمتابعة.',
        };
    }

    public function status(): int
    {
        return match ($this) {
            self::BadRequest => 400,
            self::Unauthenticated => 401,
            self::Forbidden, self::AccountNotRegistered, self::AccountSuspended => 403,
            self::NotFound => 404,
            self::MethodNotAllowed => 405,
            self::Conflict, self::NegativeStockConfirmationRequired => 409,
            self::ValidationFailed, self::WarehouseStockInsufficient => 422,
            self::TooManyRequests => 429,
            self::ServerError => 500,
        };
    }

    /** The generic code for an HTTP status that has no more specific code. */
    public static function forStatus(int $status): self
    {
        return match (true) {
            $status === 401 => self::Unauthenticated,
            $status === 403 => self::Forbidden,
            $status === 404 => self::NotFound,
            $status === 405 => self::MethodNotAllowed,
            $status === 409 => self::Conflict,
            $status === 422 => self::ValidationFailed,
            $status === 429 => self::TooManyRequests,
            $status >= 400 && $status < 500 => self::BadRequest,
            default => self::ServerError,
        };
    }
}
