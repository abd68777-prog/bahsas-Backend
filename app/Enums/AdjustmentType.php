<?php

namespace App\Enums;

/**
 * Values of bulk_price_changes.mode, invoices.discount_type, invoice_items.markup_type, invoice_items.line_discount_type, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum AdjustmentType: string implements HasLabel
{
    case Percent = 'percent';
    case Amount = 'amount';

    /** Arabic label from the requirements document: PRC-04, PRC-11, BIL-05. */
    public function label(): string
    {
        return match ($this) {
            self::Percent => 'نسبة',
            self::Amount => 'مبلغ',
        };
    }
}
