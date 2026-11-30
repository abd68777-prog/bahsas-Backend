<?php

namespace App\Enums;

/**
 * Values of invoice_items.line_type, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum InvoiceLineType: string implements HasLabel
{
    case Item = 'item';
    case DiscountNote = 'discount_note';

    /** Arabic label from the requirements document: BIL-02, section 8. */
    public function label(): string
    {
        return match ($this) {
            self::Item => 'صنف',
            self::DiscountNote => 'حسم توضيحي',
        };
    }
}
