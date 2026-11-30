<?php

namespace App\Enums;

/**
 * Values of invoice_revisions.action, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum InvoiceRevisionAction: string implements HasLabel
{
    case Edit = 'edit';
    case Cancel = 'cancel';

    /** Arabic label from the requirements document: BIL-10, BIL-12. */
    public function label(): string
    {
        return match ($this) {
            self::Edit => 'تعديل',
            self::Cancel => 'إلغاء',
        };
    }
}
