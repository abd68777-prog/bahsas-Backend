<?php

namespace App\Enums;

/**
 * Values of orders.status, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum OrderStatus: string implements HasLabel
{
    case AwaitingDistribution = 'awaiting_distribution';
    case AwaitingPreparation = 'awaiting_preparation';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /** Arabic label from the requirements document: SCH-04 (awaiting distribution) and ORD-04. */
    public function label(): string
    {
        return match ($this) {
            self::AwaitingDistribution => 'بانتظار التوزيع',
            self::AwaitingPreparation => 'بانتظار التجهيز',
            self::Preparing => 'قيد التجهيز',
            self::Ready => 'جاهز',
            self::OutForDelivery => 'خرج للتوصيل',
            self::Delivered => 'تم التسليم',
            self::Cancelled => 'ملغي',
        };
    }
}
