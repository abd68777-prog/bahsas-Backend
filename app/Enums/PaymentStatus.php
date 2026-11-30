<?php

namespace App\Enums;

/**
 * Values of invoices.payment_status, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum PaymentStatus: string implements HasLabel
{
    case PendingPosting = 'pending_posting';
    case Cash = 'cash';
    case Transfer = 'transfer';
    case InLedger = 'in_ledger';
    case PartiallyPaid = 'partially_paid';

    /** Arabic label from the requirements document: BIL-09. */
    public function label(): string
    {
        return match ($this) {
            self::PendingPosting => 'بانتظار الترحيل',
            self::Cash => 'نقدًا',
            self::Transfer => 'حوالة',
            self::InLedger => 'سُجّلت في دفتر الزبون',
            self::PartiallyPaid => 'مدفوعة جزئيًا',
        };
    }
}
