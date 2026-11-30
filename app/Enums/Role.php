<?php

namespace App\Enums;

/**
 * Values of users.role, exactly as in the schema's ENUM (CLAUDE.md §9).
 */
enum Role: string implements HasLabel
{
    case Owner = 'owner';
    case Admin = 'admin';
    case WarehouseManager = 'warehouse_manager';
    case WarehouseWorker = 'warehouse_worker';
    case ShopOwner = 'shop_owner';
    case SalesRep = 'sales_rep';
    case Customer = 'customer';

    /** Arabic label from the requirements document: Section 3 (seven roles). */
    public function label(): string
    {
        return match ($this) {
            self::Owner => 'المالك',
            self::Admin => 'الأدمن',
            self::WarehouseManager => 'مسؤول المستودع',
            self::WarehouseWorker => 'عامل المستودع',
            self::ShopOwner => 'صاحب المحل',
            self::SalesRep => 'المندوب',
            self::Customer => 'الزبون',
        };
    }
}
