<?php

namespace App\Enums;

/**
 * Values of stock_movements.type, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum MovementType: string implements HasLabel
{
    case Opening = 'opening';
    case ContainerIn = 'container_in';
    case TransferOut = 'transfer_out';
    case TransferIn = 'transfer_in';
    case TransferCancel = 'transfer_cancel';
    case Sale = 'sale';
    case InvoiceEdit = 'invoice_edit';
    case InvoiceCancel = 'invoice_cancel';
    case Return = 'return';
    case StocktakeAdjust = 'stocktake_adjust';

    /** Arabic label from the requirements document: INV-02. */
    public function label(): string
    {
        return match ($this) {
            self::Opening => 'رصيد افتتاحي',
            self::ContainerIn => 'إدخال حاوية',
            self::TransferOut => 'نقل صادر',
            self::TransferIn => 'نقل وارد',
            self::TransferCancel => 'إلغاء نقل',
            self::Sale => 'بيع',
            self::InvoiceEdit => 'تعديل فاتورة',
            self::InvoiceCancel => 'إلغاء فاتورة',
            self::Return => 'مرتجع',
            self::StocktakeAdjust => 'تسوية جرد',
        };
    }
}
