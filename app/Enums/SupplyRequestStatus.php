<?php

namespace App\Enums;

/**
 * Values of supply_requests.status, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum SupplyRequestStatus: string implements HasLabel
{
    case New = 'new';
    case Preparing = 'preparing';
    case Prepared = 'prepared';
    case Fulfilled = 'fulfilled';
    case PartiallyFulfilled = 'partially_fulfilled';
    case Unavailable = 'unavailable';
    case Cancelled = 'cancelled';

    /** Arabic label from the requirements document: REQ-06. */
    public function label(): string
    {
        return match ($this) {
            self::New => 'جديد',
            self::Preparing => 'قيد التجهيز',
            self::Prepared => 'تم التجهيز',
            self::Fulfilled => 'منفّذ',
            self::PartiallyFulfilled => 'منفّذ جزئيًا',
            self::Unavailable => 'غير متوفر',
            self::Cancelled => 'ملغى',
        };
    }
}
