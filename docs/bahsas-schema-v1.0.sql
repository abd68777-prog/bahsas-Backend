-- Bahsas Group · database schema v1.0 (draft for review)
-- Based on requirements document v1.4 (26 Nov 2026) · Deep Code
-- MySQL 8.0+ · InnoDB · utf8mb4

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ===================== المستخدمون والمواقع =====================

-- المستخدمون · USR-01, USR-03, USR-07, USR-09
CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `clerk_user_id` VARCHAR(64) NULL COMMENT 'معرّف Clerk، يُفرَّغ عند حذف حساب الزبون',
  `name` VARCHAR(120) NULL COMMENT 'يُفرَّغ عند حذف حساب الزبون',
  `email` VARCHAR(190) NULL COMMENT 'فريد لكل حساب',
  `phone` VARCHAR(30) NULL COMMENT 'للزبون إلزامي في التطبيق',
  `role` ENUM('owner','admin','warehouse_manager','warehouse_worker','shop_owner','sales_rep','customer') NOT NULL COMMENT 'الأدوار السبعة',
  `location_id` BIGINT UNSIGNED NULL COMMENT 'المستودع لمسؤوله وعامله، والمحل لصاحبه',
  `status` ENUM('active','suspended','deleted') NOT NULL DEFAULT 'active' COMMENT 'الموقوف تُبطل جلساته في Clerk',
  `last_sync_at` TIMESTAMP NULL COMMENT 'آخر مزامنة للمندوب (حد 24 ساعة)',
  `created_by` BIGINT UNSIGNED NULL COMMENT 'المالك الذي أنشأ حساب الموظف',
  `deleted_at` TIMESTAMP NULL COMMENT 'وقت حذف حساب الزبون',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_clerk_user_id` (`clerk_user_id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `ix_users_role_status` (`role`, `status`),
  CONSTRAINT `fk_users_location_id` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `fk_users_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='المستخدمون — كل حسابات النظام بأدوارها السبعة. كلمة المرور في Clerk، والدور والموقع هنا.';

-- السجلات التجارية · IVF-01, IVF-02
CREATE TABLE `commercial_registers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `number` VARCHAR(30) NOT NULL COMMENT 'مثل 94539',
  `label` VARCHAR(120) NULL COMMENT 'وصف داخلي',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_commercial_registers_number` (`number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='السجلات التجارية — سجل تجاري واحد قد يشترك فيه أكثر من محل، مثل مناخلية 2 و3.';

-- المواقع · LOC-01 – LOC-04
CREATE TABLE `locations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `type` ENUM('warehouse','shop') NOT NULL COMMENT 'مستودع أو محل',
  `name` VARCHAR(120) NOT NULL,
  `address` VARCHAR(255) NULL,
  `phones` VARCHAR(120) NULL COMMENT 'تُطبع على الفاتورة',
  `latitude` DECIMAL(10,7) NULL,
  `longitude` DECIMAL(10,7) NULL,
  `supplying_warehouse_id` BIGINT UNSIGNED NULL COMMENT 'المستودع المزوّد الافتراضي للمحل',
  `commercial_register_id` BIGINT UNSIGNED NULL COMMENT 'للمحل فقط',
  `is_active` BOOLEAN NOT NULL DEFAULT 1 COMMENT 'الإيقاف المؤقت مع حفظ السجلات',
  `sort_order` SMALLINT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_locations_type_is_active` (`type`, `is_active`),
  CONSTRAINT `fk_locations_supplying_warehouse_id` FOREIGN KEY (`supplying_warehouse_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `fk_locations_commercial_register_id` FOREIGN KEY (`commercial_register_id`) REFERENCES `commercial_registers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='المواقع — المستودعات والمحلات، ولكل منها رصيد مستقل.';

-- توفر المحلات · LOC-05, BR-12
CREATE TABLE `location_availability` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `location_id` BIGINT UNSIGNED NOT NULL,
  `status` ENUM('available','unavailable') NOT NULL,
  `starts_at` DATETIME NULL COMMENT 'من',
  `ends_at` DATETIME NULL COMMENT 'إلى، فارغ يعني حتى إشعار آخر',
  `reason` VARCHAR(255) NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_location_availability_location_id_starts_at` (`location_id`, `starts_at`),
  CONSTRAINT `fk_location_availability_location_id` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `fk_location_availability_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='توفر المحلات — فترات «غير متوفر» للمحل (صيانة مثلًا). المحل غير المتوفر لا يظهر للزبون ولا يستقبل طلبات.';

-- جدول التوزيع · SCH-01, SCH-02
CREATE TABLE `distribution_schedule` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `weekday` TINYINT UNSIGNED NOT NULL COMMENT '0 السبت … 6 الجمعة',
  `location_id` BIGINT UNSIGNED NOT NULL COMMENT 'محل اليوم',
  `updated_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_distribution_schedule_weekday` (`weekday`),
  CONSTRAINT `fk_distribution_schedule_location_id` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `fk_distribution_schedule_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='جدول التوزيع — محل واحد لكل يوم من أيام الأسبوع، وجدول واحد لكل المندوبين.';

-- استثناءات الجدول · SCH-03
CREATE TABLE `schedule_exceptions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `date` DATE NOT NULL,
  `location_id` BIGINT UNSIGNED NOT NULL COMMENT 'المحل البديل',
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_schedule_exceptions_date` (`date`),
  CONSTRAINT `fk_schedule_exceptions_location_id` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `fk_schedule_exceptions_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='استثناءات الجدول — تبديل محل يوم محدد، ويتقدم على الجدول الأسبوعي.';

-- ===================== الكتالوج والأسعار =====================

-- التصنيفات · CAT-01
CREATE TABLE `categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `name` VARCHAR(120) NOT NULL,
  `image_path` VARCHAR(255) NULL,
  `sort_order` SMALLINT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='التصنيفات — تصنيفات بمستوى واحد.';

-- مجموعات العرض · CAT-02, CNT-04
CREATE TABLE `collections` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `name` VARCHAR(120) NOT NULL,
  `container_id` BIGINT UNSIGNED NULL COMMENT 'الحاوية المرتبطة',
  `is_active` BOOLEAN NOT NULL DEFAULT 1,
  `sort_order` SMALLINT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_collections_container_id` FOREIGN KEY (`container_id`) REFERENCES `containers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='مجموعات العرض — مثل «بضاعة شهر 11»، وقد ترتبط بحاوية.';

-- منتجات المجموعة · CAT-02
CREATE TABLE `collection_product` (
  `collection_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `sort_order` SMALLINT NOT NULL DEFAULT 0,
  PRIMARY KEY (`collection_id`, `product_id`),
  CONSTRAINT `fk_collection_product_collection_id` FOREIGN KEY (`collection_id`) REFERENCES `collections` (`id`),
  CONSTRAINT `fk_collection_product_product_id` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='منتجات المجموعة — علاقة متعدد بمتعدد بين المجموعات والمنتجات.';

-- أسماء الوحدات · UNT-02, UNT-09
CREATE TABLE `units` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `name` VARCHAR(40) NOT NULL,
  `is_package` BOOLEAN NOT NULL DEFAULT 0 COMMENT 'الطرد: وحدة إدخال الكميات وعرض الرصيد',
  `sort_order` SMALLINT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_units_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='أسماء الوحدات — قائمة يديرها المالك: قطعة، علبة، دزينة، طرد.';

-- المنتجات · CAT-03 – CAT-13, BR-13, BR-22, BR-24
CREATE TABLE `products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `category_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(190) NOT NULL COMMENT 'عربي وأرقام ورموز',
  `name_en` VARCHAR(190) NULL COMMENT 'يُطبع العربي إن كان فارغًا',
  `description` TEXT NULL,
  `internal_code` VARCHAR(40) NULL COMMENT 'لا يظهر للزبون',
  `origin` VARCHAR(60) NULL COMMENT 'عمود المنشأ في الفاتورة',
  `pricing_unit_id` BIGINT UNSIGNED NOT NULL COMMENT 'الوحدة التي يُحدَّد بها السعر',
  `pricing_status` ENUM('pending','priced') NOT NULL DEFAULT 'pending' COMMENT '«بانتظار التسعير»',
  `is_archived` BOOLEAN NOT NULL DEFAULT 0 COMMENT 'بدل الحذف',
  `sort_order` INT NOT NULL DEFAULT 0 COMMENT 'الترتيب بالسحب داخل التصنيف',
  `search_text` TEXT NOT NULL COMMENT 'نص مطبَّع دون همزات وتشكيل للبحث',
  `created_by` BIGINT UNSIGNED NOT NULL COMMENT 'من أضافه (مسؤول المستودع مثلًا)',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_internal_code` (`internal_code`),
  KEY `ix_products_category_id_sort_order` (`category_id`, `sort_order`),
  KEY `ix_products_pricing_status_is_archived` (`pricing_status`, `is_archived`),
  FULLTEXT KEY `ft_products_search_text` (`search_text`),
  CONSTRAINT `fk_products_category_id` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `fk_products_pricing_unit_id` FOREIGN KEY (`pricing_unit_id`) REFERENCES `units` (`id`),
  CONSTRAINT `fk_products_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='المنتجات — الصنف في الكتالوج. لا يظهر في التطبيق حتى يسعّره المالك.';

-- صور المنتج · CAT-03, CAT-08
CREATE TABLE `product_images` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `product_id` BIGINT UNSIGNED NOT NULL,
  `path` VARCHAR(255) NOT NULL,
  `thumb_path` VARCHAR(255) NOT NULL COMMENT 'للإنترنت البطيء وللمندوب دون إنترنت',
  `sort_order` SMALLINT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_product_images_product_id` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='صور المنتج — الصورة المضغوطة ونسختها المصغرة.';

-- المقاسات · CAT-04, PRC-09, INV-03
CREATE TABLE `product_variants` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `product_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(80) NOT NULL COMMENT '«افتراضي» للمنتج بلا مقاسات',
  `internal_code` VARCHAR(40) NULL,
  `cost_price_usd` DECIMAL(12,2) NULL COMMENT 'كلفة القطعة، للمالك فقط',
  `default_min_qty` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'الحد الأدنى بالقطع، يُنسخ لكل موقع',
  `is_archived` BOOLEAN NOT NULL DEFAULT 0,
  `sort_order` SMALLINT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product_variants_internal_code` (`internal_code`),
  KEY `ix_product_variants_product_id` (`product_id`),
  CONSTRAINT `fk_product_variants_product_id` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='المقاسات — نسخة من المنتج لها سعر ومخزون مستقلان. المنتج بلا مقاسات له مقاس افتراضي واحد.';

-- وحدات المنتج · UNT-02 – UNT-08
CREATE TABLE `product_units` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `product_id` BIGINT UNSIGNED NOT NULL,
  `unit_id` BIGINT UNSIGNED NOT NULL,
  `pieces_per_unit` INT UNSIGNED NOT NULL COMMENT 'الدزينة 12، والعلبة والطرد حسب المنتج',
  `is_sellable` BOOLEAN NOT NULL DEFAULT 1 COMMENT 'مسموحة للبيع',
  `locked_at` TIMESTAMP NULL COMMENT 'بعد أول حركة مخزون لا يُعدَّل عدد القطع',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product_units_product_id_unit_id` (`product_id`, `unit_id`),
  CONSTRAINT `fk_product_units_product_id` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `fk_product_units_unit_id` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='وحدات المنتج — الوحدات المفعّلة لكل منتج وعدد القطع فيها، وهو نفسه لكل المقاسات.';

-- أسعار الجملة · PRC-01 – PRC-04, UNT-04
CREATE TABLE `variant_prices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `variant_id` BIGINT UNSIGNED NOT NULL,
  `product_unit_id` BIGINT UNSIGNED NOT NULL,
  `price_usd` DECIMAL(12,2) NOT NULL COMMENT 'سعر الجملة بالدولار',
  `is_override` BOOLEAN NOT NULL DEFAULT 0 COMMENT '1 = سعر خاص لغير وحدة التسعير',
  `updated_by` BIGINT UNSIGNED NOT NULL COMMENT 'المالك فقط',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_variant_prices_variant_id_product_unit_id` (`variant_id`, `product_unit_id`),
  CONSTRAINT `fk_variant_prices_variant_id` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`),
  CONSTRAINT `fk_variant_prices_product_unit_id` FOREIGN KEY (`product_unit_id`) REFERENCES `product_units` (`id`),
  CONSTRAINT `fk_variant_prices_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='أسعار الجملة — سطر لسعر وحدة التسعير لكل مقاس، وسطر إضافي فقط للوحدة التي لها سعر خاص. باقي الوحدات تُحسب.';

-- التعديلات الجماعية · PRC-04, PRC-05
CREATE TABLE `bulk_price_changes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `scope` ENUM('category','selected') NOT NULL,
  `category_id` BIGINT UNSIGNED NULL,
  `mode` ENUM('percent','amount') NOT NULL,
  `value` DECIMAL(10,2) NOT NULL COMMENT 'موجب للرفع وسالب للخفض',
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_bulk_price_changes_category_id` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `fk_bulk_price_changes_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='التعديلات الجماعية — كل تعديل جماعي بنسبة أو مبلغ، لربط سطوره في سجل الأسعار.';

-- سجل الأسعار · PRC-06, BR-18
CREATE TABLE `price_history` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `variant_price_id` BIGINT UNSIGNED NOT NULL,
  `old_price_usd` DECIMAL(12,2) NULL COMMENT 'فارغ عند أول تسعير',
  `new_price_usd` DECIMAL(12,2) NOT NULL,
  `bulk_change_id` BIGINT UNSIGNED NULL,
  `changed_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_price_history_variant_price_id_created_at` (`variant_price_id`, `created_at`),
  CONSTRAINT `fk_price_history_variant_price_id` FOREIGN KEY (`variant_price_id`) REFERENCES `variant_prices` (`id`),
  CONSTRAINT `fk_price_history_bulk_change_id` FOREIGN KEY (`bulk_change_id`) REFERENCES `bulk_price_changes` (`id`),
  CONSTRAINT `fk_price_history_changed_by` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='سجل الأسعار — السعر القديم والجديد والمستخدم والوقت.';

-- سعر الصرف · PRC-10, BR-21
CREATE TABLE `exchange_rates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `rate_syp` DECIMAL(12,2) NOT NULL COMMENT 'ليرة سورية لكل دولار',
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_exchange_rates_created_at` (`created_at`),
  CONSTRAINT `fk_exchange_rates_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='سعر الصرف — سجل سعر الدولار بالليرة. آخر سطر هو المعتمد.';

-- ===================== المخزون وحركة البضاعة =====================

-- الأرصدة · INV-01, INV-03, INV-08, INV-10, BR-04
CREATE TABLE `stock_balances` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `variant_id` BIGINT UNSIGNED NOT NULL,
  `location_id` BIGINT UNSIGNED NOT NULL,
  `qty_pieces` INT NOT NULL DEFAULT 0 COMMENT 'قد يكون سالبًا في المحل فقط',
  `min_qty` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'الحد الأدنى لهذا الموقع',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_stock_balances_variant_id_location_id` (`variant_id`, `location_id`),
  KEY `ix_stock_balances_location_id_qty_pieces` (`location_id`, `qty_pieces`),
  CONSTRAINT `fk_stock_balances_variant_id` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`),
  CONSTRAINT `fk_stock_balances_location_id` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='الأرصدة — رصيد كل مقاس في كل موقع بالقطع. يُحدَّث مع الحركة في عملية واحدة، وقد يكون سالبًا في المحل فقط.';

-- الحركات · INV-02, BR-06, BR-18, NFR-05
CREATE TABLE `stock_movements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `type` ENUM('opening','container_in','transfer_out','transfer_in','transfer_cancel','sale','invoice_edit','invoice_cancel','return','stocktake_adjust') NOT NULL COMMENT 'أنواع الحركة العشرة',
  `variant_id` BIGINT UNSIGNED NOT NULL,
  `location_id` BIGINT UNSIGNED NOT NULL,
  `qty_pieces` INT NOT NULL COMMENT '+ إدخال، − إخراج',
  `balance_after` INT NOT NULL COMMENT 'الرصيد بعد الحركة، للتدقيق',
  `reference_type` VARCHAR(40) NOT NULL COMMENT 'invoice, transfer, container, return, stocktake',
  `reference_id` BIGINT UNSIGNED NOT NULL COMMENT 'معرّف المستند المسبب',
  `negative_approved` BOOLEAN NOT NULL DEFAULT 0 COMMENT 'موافقة البيع بلا رصيد',
  `user_id` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_stock_movements_location_id_variant_id_created_at` (`location_id`, `variant_id`, `created_at`),
  KEY `ix_stock_movements_reference_type_reference_id` (`reference_type`, `reference_id`),
  KEY `ix_stock_movements_type_created_at` (`type`, `created_at`),
  CONSTRAINT `fk_stock_movements_variant_id` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`),
  CONSTRAINT `fk_stock_movements_location_id` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `fk_stock_movements_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='الحركات — كل تغيير على رصيد. لا تُعدَّل ولا تُحذف، ومجموعها يعيد بناء الرصيد.';

-- الحاويات · CNT-01 – CNT-06
CREATE TABLE `containers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `number` VARCHAR(60) NOT NULL COMMENT 'الاسم أو الرقم',
  `arrival_date` DATE NOT NULL,
  `warehouse_id` BIGINT UNSIGNED NOT NULL COMMENT 'المستودع المستلم',
  `status` ENUM('draft','confirmed') NOT NULL DEFAULT 'draft',
  `notes` TEXT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `confirmed_by` BIGINT UNSIGNED NULL,
  `confirmed_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_containers_warehouse_id_status` (`warehouse_id`, `status`),
  CONSTRAINT `fk_containers_warehouse_id` FOREIGN KEY (`warehouse_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `fk_containers_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_containers_confirmed_by` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='الحاويات — شحنة واردة. تُحفظ مسودة ثم تُؤكَّد، ولا تُعدَّل بعد التأكيد.';

-- أسطر الحاوية · CNT-02, UNT-05
CREATE TABLE `container_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `container_id` BIGINT UNSIGNED NOT NULL,
  `variant_id` BIGINT UNSIGNED NOT NULL,
  `packages` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'عدد الطرود',
  `loose_pieces` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'القطع الفرط',
  `qty_pieces` INT UNSIGNED NOT NULL COMMENT 'المجموع بالقطع',
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_container_items_container_id` (`container_id`),
  CONSTRAINT `fk_container_items_container_id` FOREIGN KEY (`container_id`) REFERENCES `containers` (`id`),
  CONSTRAINT `fk_container_items_variant_id` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`),
  CONSTRAINT `fk_container_items_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='أسطر الحاوية — الكمية كما أُدخلت (طرود وقطع فرط) ومجموعها بالقطع.';

-- مستندات النقل · TRF-01 – TRF-07
CREATE TABLE `transfers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `number` INT UNSIGNED NOT NULL COMMENT 'رقم تسلسلي',
  `source_location_id` BIGINT UNSIGNED NOT NULL,
  `destination_location_id` BIGINT UNSIGNED NOT NULL,
  `supply_request_id` BIGINT UNSIGNED NULL COMMENT 'إن كان تنفيذًا لطلب تزويد',
  `status` ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  `created_by` BIGINT UNSIGNED NOT NULL,
  `cancelled_by` BIGINT UNSIGNED NULL,
  `cancelled_at` TIMESTAMP NULL,
  `cancel_reason` VARCHAR(255) NULL COMMENT 'إلزامي عند الإلغاء',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_transfers_number` (`number`),
  KEY `ix_transfers_source_location_id_created_at` (`source_location_id`, `created_at`),
  KEY `ix_transfers_destination_location_id_created_at` (`destination_location_id`, `created_at`),
  CONSTRAINT `fk_transfers_source_location_id` FOREIGN KEY (`source_location_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `fk_transfers_destination_location_id` FOREIGN KEY (`destination_location_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `fk_transfers_supply_request_id` FOREIGN KEY (`supply_request_id`) REFERENCES `supply_requests` (`id`),
  CONSTRAINT `fk_transfers_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_transfers_cancelled_by` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='مستندات النقل — نقل فوري بين موقعين دون حالة «في الطريق». الإلغاء يعيد الكميات بحركتين.';

-- أسطر النقل · TRF-02, TRF-04
CREATE TABLE `transfer_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `transfer_id` BIGINT UNSIGNED NOT NULL,
  `variant_id` BIGINT UNSIGNED NOT NULL,
  `qty_pieces` INT UNSIGNED NOT NULL,
  `wholesale_price_usd` DECIMAL(12,2) NOT NULL COMMENT 'سعر القطعة بالجملة للمرجع على المستند',
  PRIMARY KEY (`id`),
  KEY `ix_transfer_items_transfer_id` (`transfer_id`),
  CONSTRAINT `fk_transfer_items_transfer_id` FOREIGN KEY (`transfer_id`) REFERENCES `transfers` (`id`),
  CONSTRAINT `fk_transfer_items_variant_id` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='أسطر النقل — ';

-- طلبات التزويد · REQ-01 – REQ-10, BR-20
CREATE TABLE `supply_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `number` INT UNSIGNED NOT NULL,
  `requesting_location_id` BIGINT UNSIGNED NOT NULL COMMENT 'المحل أو المستودع الطالب',
  `supplying_warehouse_id` BIGINT UNSIGNED NOT NULL COMMENT 'المزوّد الافتراضي للطالب',
  `status` ENUM('new','preparing','prepared','fulfilled','partially_fulfilled','unavailable','cancelled') NOT NULL DEFAULT 'new' COMMENT 'الحالات السبع',
  `invoice_id` BIGINT UNSIGNED NULL COMMENT 'إن اقتُرح من فاتورة ناقصة',
  `order_id` BIGINT UNSIGNED NULL COMMENT 'أو من طلب زبون',
  `note` TEXT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_supply_requests_number` (`number`),
  KEY `ix_supply_requests_supplying_warehouse_id_status` (`supplying_warehouse_id`, `status`),
  KEY `ix_supply_requests_requesting_location_id_status` (`requesting_location_id`, `status`),
  CONSTRAINT `fk_supply_requests_requesting_location_id` FOREIGN KEY (`requesting_location_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `fk_supply_requests_supplying_warehouse_id` FOREIGN KEY (`supplying_warehouse_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `fk_supply_requests_invoice_id` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`),
  CONSTRAINT `fk_supply_requests_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `fk_supply_requests_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='طلبات التزويد — طلب من محل أو مستودع لمستودع مزوّد. العامل يجهّز والمسؤول ينفّذ.';

-- أسطر طلب التزويد · REQ-01, REQ-04, REQ-05
CREATE TABLE `supply_request_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `supply_request_id` BIGINT UNSIGNED NOT NULL,
  `variant_id` BIGINT UNSIGNED NOT NULL,
  `requested_qty_pieces` INT UNSIGNED NOT NULL,
  `availability` ENUM('full','partial','unavailable') NULL COMMENT 'يحدده مسؤول المستودع',
  `fulfilled_qty_pieces` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'ضمن رصيد المستودع',
  PRIMARY KEY (`id`),
  KEY `ix_supply_request_items_supply_request_id` (`supply_request_id`),
  CONSTRAINT `fk_supply_request_items_supply_request_id` FOREIGN KEY (`supply_request_id`) REFERENCES `supply_requests` (`id`),
  CONSTRAINT `fk_supply_request_items_variant_id` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='أسطر طلب التزويد — المطلوب، وقرار المسؤول لكل صنف، والمنفَّذ.';

-- سجل حالات التزويد · REQ-06, REQ-10
CREATE TABLE `supply_request_status_history` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `supply_request_id` BIGINT UNSIGNED NOT NULL,
  `status` VARCHAR(30) NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_supply_request_status_history_supply_request_id_created_at` (`supply_request_id`, `created_at`),
  CONSTRAINT `fk_supply_request_status_history_supply_request_id` FOREIGN KEY (`supply_request_id`) REFERENCES `supply_requests` (`id`),
  CONSTRAINT `fk_supply_request_status_history_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='سجل حالات التزويد — من غيّر الحالة ومتى، ومنه «قيد التجهيز» و«تم التجهيز» من العامل.';

-- الجرد · STK-01 – STK-06
CREATE TABLE `stocktakes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `location_id` BIGINT UNSIGNED NOT NULL,
  `scope` ENUM('full','category') NOT NULL,
  `category_id` BIGINT UNSIGNED NULL,
  `source` ENUM('manual','excel') NOT NULL DEFAULT 'manual' COMMENT 'Excel من الويب فقط',
  `status` ENUM('draft','confirmed','cancelled') NOT NULL DEFAULT 'draft',
  `created_by` BIGINT UNSIGNED NOT NULL,
  `confirmed_by` BIGINT UNSIGNED NULL,
  `confirmed_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_stocktakes_location_id_status` (`location_id`, `status`),
  CONSTRAINT `fk_stocktakes_location_id` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `fk_stocktakes_category_id` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `fk_stocktakes_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_stocktakes_confirmed_by` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='الجرد — جرد كامل أو لتصنيف لموقع واحد. الفروقات تُحسب لحظة تأكيد التسوية.';

-- أسطر الجرد · STK-02, STK-03
CREATE TABLE `stocktake_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `stocktake_id` BIGINT UNSIGNED NOT NULL,
  `variant_id` BIGINT UNSIGNED NOT NULL,
  `counted_packages` INT UNSIGNED NOT NULL DEFAULT 0,
  `counted_loose` INT UNSIGNED NOT NULL DEFAULT 0,
  `counted_qty_pieces` INT NOT NULL COMMENT 'العد الفعلي بالقطع',
  `system_qty_pieces` INT NULL COMMENT 'رصيد النظام لحظة التأكيد',
  `difference_pieces` INT NULL COMMENT 'العد − النظام',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_stocktake_items_stocktake_id_variant_id` (`stocktake_id`, `variant_id`),
  CONSTRAINT `fk_stocktake_items_stocktake_id` FOREIGN KEY (`stocktake_id`) REFERENCES `stocktakes` (`id`),
  CONSTRAINT `fk_stocktake_items_variant_id` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='أسطر الجرد — ';

-- ===================== الزبائن والطلبات والفواتير =====================

-- قائمة الزبائن · CUS-01 – CUS-09, BR-26
CREATE TABLE `customers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(30) NOT NULL COMMENT 'يمنع تكرار الزبون',
  `region` VARCHAR(120) NULL COMMENT '«المقيم في» على الفاتورة',
  `note` VARCHAR(255) NULL,
  `user_id` BIGINT UNSIGNED NULL COMMENT 'حساب التطبيق المرتبط',
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_customers_phone` (`phone`),
  UNIQUE KEY `uq_customers_user_id` (`user_id`),
  KEY `ix_customers_name` (`name`),
  CONSTRAINT `fk_customers_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_customers_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='قائمة الزبائن — قائمة واحدة للمجموعة، والهاتف يميّز كل زبون.';

-- الطلبات · ORD-01 – ORD-11, SCH-04, OFL-03 – OFL-05
CREATE TABLE `orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `number` INT UNSIGNED NOT NULL COMMENT 'رقم فريد للطلب',
  `client_uuid` CHAR(36) NULL COMMENT 'يولده جهاز المندوب لمنع التكرار',
  `source` ENUM('customer','sales_rep') NOT NULL,
  `customer_user_id` BIGINT UNSIGNED NULL COMMENT 'زبون التطبيق',
  `sales_rep_id` BIGINT UNSIGNED NULL COMMENT 'المندوب',
  `customer_name` VARCHAR(120) NULL COMMENT 'كما كتبه المندوب',
  `customer_phone` VARCHAR(30) NULL COMMENT 'كما كتبه المندوب',
  `location_id` BIGINT UNSIGNED NULL COMMENT 'فارغ = بانتظار التوزيع',
  `status` ENUM('awaiting_distribution','awaiting_preparation','preparing','ready','out_for_delivery','delivered','cancelled') NOT NULL DEFAULT 'awaiting_preparation',
  `cancel_reason` VARCHAR(255) NULL,
  `note` TEXT NULL,
  `device_created_at` DATETIME NULL COMMENT 'يحدد محل اليوم، وليس وقت المزامنة',
  `synced_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_number` (`number`),
  UNIQUE KEY `uq_orders_client_uuid` (`client_uuid`),
  KEY `ix_orders_location_id_status` (`location_id`, `status`),
  KEY `ix_orders_sales_rep_id_created_at` (`sales_rep_id`, `created_at`),
  KEY `ix_orders_customer_user_id` (`customer_user_id`),
  CONSTRAINT `fk_orders_customer_user_id` FOREIGN KEY (`customer_user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_orders_sales_rep_id` FOREIGN KEY (`sales_rep_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_orders_location_id` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='الطلبات — طلب زبون أو مندوب. لا يحجز المخزون ولا يخصم منه.';

-- أسطر الطلب · ORD-01, ORD-02, OFL-06
CREATE TABLE `order_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `order_id` BIGINT UNSIGNED NOT NULL,
  `variant_id` BIGINT UNSIGNED NOT NULL,
  `product_unit_id` BIGINT UNSIGNED NOT NULL COMMENT 'وحدة البيع',
  `quantity` INT UNSIGNED NOT NULL COMMENT 'بوحدة البيع',
  `pieces_per_unit` INT UNSIGNED NOT NULL,
  `unit_price_usd` DECIMAL(12,2) NOT NULL COMMENT 'سعر الجملة وقت الطلب',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_order_items_order_id` (`order_id`),
  CONSTRAINT `fk_order_items_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `fk_order_items_variant_id` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`),
  CONSTRAINT `fk_order_items_product_unit_id` FOREIGN KEY (`product_unit_id`) REFERENCES `product_units` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='أسطر الطلب — الأسعار بالجملة للمرجع فقط.';

-- سجل حالات الطلب · ORD-04, ORD-05, SCH-05
CREATE TABLE `order_status_history` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `order_id` BIGINT UNSIGNED NOT NULL,
  `status` VARCHAR(30) NOT NULL,
  `location_id` BIGINT UNSIGNED NULL COMMENT 'عند إعادة التوزيع',
  `user_id` BIGINT UNSIGNED NULL,
  `note` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_order_status_history_order_id_created_at` (`order_id`, `created_at`),
  CONSTRAINT `fk_order_status_history_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `fk_order_status_history_location_id` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `fk_order_status_history_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='سجل حالات الطلب — ';

-- تسلسل الفواتير · BIL-07, IVF-06, IVF-07, BR-07
CREATE TABLE `invoice_sequences` (
  `location_id` BIGINT UNSIGNED NOT NULL,
  `year` SMALLINT UNSIGNED NOT NULL COMMENT '2026',
  `last_number` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'آخر تسلسل صادر',
  PRIMARY KEY (`location_id`, `year`),
  CONSTRAINT `fk_invoice_sequences_location_id` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='تسلسل الفواتير — سطر لكل (محل، سنة). يُقفل داخل عملية الإصدار فلا يتكرر رقم.';

-- الفواتير · BIL-01 – BIL-17, IVF-03 – IVF-09, BR-05, BR-16, BR-17, BR-19
CREATE TABLE `invoices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `location_id` BIGINT UNSIGNED NOT NULL COMMENT 'المحل أو المستودع المصدر',
  `year` SMALLINT UNSIGNED NOT NULL,
  `sequence` INT UNSIGNED NOT NULL,
  `number` CHAR(7) NOT NULL COMMENT 'خانتا السنة + خمس للتسلسل: 2600001',
  `order_id` BIGINT UNSIGNED NULL COMMENT 'الطلب لا يتحوّل مرتين',
  `customer_id` BIGINT UNSIGNED NULL COMMENT 'فارغ للبيع العابر',
  `currency` ENUM('USD','SYP') NOT NULL DEFAULT 'USD',
  `exchange_rate` DECIMAL(12,2) NOT NULL COMMENT 'منسوخ لحظة الإصدار',
  `commercial_register_no` VARCHAR(30) NULL COMMENT 'منسوخ',
  `tax_no` VARCHAR(30) NULL COMMENT 'منسوخ',
  `financial_no` VARCHAR(30) NULL COMMENT 'منسوخ',
  `subtotal` DECIMAL(15,2) NOT NULL COMMENT 'مجموع الأسطر بعد حسوماتها',
  `note_discounts_total` DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'أسطر الحسم التوضيحية',
  `discount_type` ENUM('percent','amount') NULL COMMENT 'حسم الفاتورة',
  `discount_value` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `discount_amount` DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'ومنه فرق تعديل الصافي يدويًا',
  `previous_balance` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `previous_balance_note` VARCHAR(255) NULL,
  `net_total` DECIMAL(15,2) NOT NULL COMMENT 'بعملة الفاتورة؛ الليرة مقرّبة لأقرب 100',
  `net_total_syp` DECIMAL(15,0) NULL COMMENT 'لفاتورة الدولار: الصافي × السعر لأقرب 100',
  `payment_status` ENUM('pending_posting','cash','transfer','in_ledger','partially_paid') NOT NULL DEFAULT 'pending_posting' COMMENT 'للمتابعة فقط',
  `status_note` VARCHAR(255) NULL,
  `is_cancelled` BOOLEAN NOT NULL DEFAULT 0,
  `cancel_reason` VARCHAR(255) NULL,
  `cancelled_by` BIGINT UNSIGNED NULL,
  `cancelled_at` TIMESTAMP NULL,
  `negative_stock_approved` BOOLEAN NOT NULL DEFAULT 0 COMMENT 'موافقة البيع بلا رصيد',
  `issued_by` BIGINT UNSIGNED NOT NULL,
  `issued_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoices_order_id` (`order_id`),
  UNIQUE KEY `uq_invoices_location_id_year_sequence` (`location_id`, `year`, `sequence`),
  KEY `ix_invoices_number` (`number`),
  KEY `ix_invoices_customer_id_issued_at` (`customer_id`, `issued_at`),
  KEY `ix_invoices_location_id_issued_at` (`location_id`, `issued_at`),
  KEY `ix_invoices_payment_status` (`payment_status`),
  CONSTRAINT `fk_invoices_location_id` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `fk_invoices_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `fk_invoices_customer_id` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `fk_invoices_cancelled_by` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_invoices_issued_by` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='الفواتير — مستند البيع. تُنسخ إليه الأسعار وسعر الصرف والسجل والرقم الضريبي لحظة الإصدار.';

-- أسطر الفاتورة · BIL-02, BIL-03, PRC-11 – PRC-13, IVF-10, BR-25
CREATE TABLE `invoice_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `invoice_id` BIGINT UNSIGNED NOT NULL,
  `line_type` ENUM('item','discount_note') NOT NULL DEFAULT 'item',
  `variant_id` BIGINT UNSIGNED NULL,
  `product_unit_id` BIGINT UNSIGNED NULL,
  `description` VARCHAR(255) NOT NULL COMMENT 'اسم المنتج أو «حسم على المثقب»',
  `variant_name` VARCHAR(80) NULL COMMENT 'منسوخ',
  `unit_name` VARCHAR(40) NULL COMMENT 'منسوخ',
  `origin` VARCHAR(60) NULL COMMENT 'منسوخ',
  `pieces_per_unit` INT UNSIGNED NULL COMMENT 'منسوخ',
  `quantity` INT UNSIGNED NULL COMMENT 'بوحدة البيع',
  `wholesale_price` DECIMAL(15,2) NULL COMMENT 'بعملة الفاتورة',
  `markup_type` ENUM('percent','amount') NULL COMMENT 'إضافة المفرق',
  `markup_value` DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'صفر أو أكثر',
  `final_unit_price` DECIMAL(15,2) NULL COMMENT 'الجملة + الإضافة، وهو المطبوع',
  `line_discount_type` ENUM('percent','amount') NULL,
  `line_discount_value` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `line_total` DECIMAL(15,2) NOT NULL COMMENT 'سالب لسطر الحسم التوضيحي',
  `sort_order` SMALLINT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_invoice_items_invoice_id` (`invoice_id`),
  KEY `ix_invoice_items_variant_id` (`variant_id`),
  CONSTRAINT `fk_invoice_items_invoice_id` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`),
  CONSTRAINT `fk_invoice_items_variant_id` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`),
  CONSTRAINT `fk_invoice_items_product_unit_id` FOREIGN KEY (`product_unit_id`) REFERENCES `product_units` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='أسطر الفاتورة — صنف أو سطر حسم توضيحي. سعر الجملة والإضافة محفوظان منفصلين، ويُطبع السعر النهائي فقط.';

-- سجل تعديل الفواتير · BIL-10, BIL-12
CREATE TABLE `invoice_revisions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `invoice_id` BIGINT UNSIGNED NOT NULL,
  `action` ENUM('edit','cancel') NOT NULL,
  `old_snapshot` JSON NOT NULL,
  `new_snapshot` JSON NULL,
  `reason` VARCHAR(255) NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_invoice_revisions_invoice_id_created_at` (`invoice_id`, `created_at`),
  CONSTRAINT `fk_invoice_revisions_invoice_id` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`),
  CONSTRAINT `fk_invoice_revisions_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='سجل تعديل الفواتير — النسخة القديمة والجديدة والسبب لكل تعديل أو إلغاء.';

-- المرتجعات · RET-01 – RET-05, BR-08, BR-23
CREATE TABLE `returns` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `number` INT UNSIGNED NOT NULL,
  `invoice_id` BIGINT UNSIGNED NOT NULL,
  `location_id` BIGINT UNSIGNED NOT NULL COMMENT '= محل الفاتورة دائمًا',
  `currency` ENUM('USD','SYP') NOT NULL COMMENT 'عملة الفاتورة الأصلية',
  `total_amount` DECIMAL(15,2) NOT NULL,
  `reason` VARCHAR(255) NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_returns_number` (`number`),
  KEY `ix_returns_invoice_id` (`invoice_id`),
  CONSTRAINT `fk_returns_invoice_id` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`),
  CONSTRAINT `fk_returns_location_id` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `fk_returns_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='المرتجعات — مرتبط بفاتورة أصلية، وبضاعته تعود لمحل الفاتورة فقط.';

-- أسطر المرتجع · RET-02, RET-04, BR-08
CREATE TABLE `return_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `return_id` BIGINT UNSIGNED NOT NULL,
  `invoice_item_id` BIGINT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL COMMENT 'بوحدة البيع',
  `qty_pieces` INT UNSIGNED NOT NULL,
  `unit_refund_price` DECIMAL(15,2) NOT NULL COMMENT 'السعر النهائي بعد الحسومات بالتناسب',
  `line_total` DECIMAL(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_return_items_invoice_item_id` (`invoice_item_id`),
  CONSTRAINT `fk_return_items_return_id` FOREIGN KEY (`return_id`) REFERENCES `returns` (`id`),
  CONSTRAINT `fk_return_items_invoice_item_id` FOREIGN KEY (`invoice_item_id`) REFERENCES `invoice_items` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='أسطر المرتجع — مرتبطة بسطر الفاتورة، ومجموعها لا يتجاوز الكمية المباعة.';

-- ===================== النظام =====================

-- المفضلة · USR-03, USR-07
CREATE TABLE `favorites` (
  `user_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `product_id`),
  CONSTRAINT `fk_favorites_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_favorites_product_id` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='المفضلة — تُحذف مع حساب الزبون.';

-- الإشعارات · NTF-01 – NTF-07
CREATE TABLE `notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `user_id` BIGINT UNSIGNED NOT NULL COMMENT 'المستلم',
  `type` VARCHAR(40) NOT NULL COMMENT 'new_order, low_stock, supply_result …',
  `title` VARCHAR(190) NOT NULL,
  `body` VARCHAR(500) NULL COMMENT 'دون بيانات شخصية',
  `data` JSON NULL COMMENT 'المستند المرتبط',
  `channel` ENUM('push','panel') NOT NULL,
  `read_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_notifications_user_id_read_at` (`user_id`, `read_at`),
  CONSTRAINT `fk_notifications_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='الإشعارات — إشعارات Push وتنبيهات اللوحة الواردة في NTF فقط.';

-- رموز الأجهزة · NTF, USR-07
CREATE TABLE `device_tokens` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `user_id` BIGINT UNSIGNED NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `platform` ENUM('ios','android') NOT NULL,
  `last_seen_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_device_tokens_token` (`token`),
  CONSTRAINT `fk_device_tokens_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='رموز الأجهزة — تُحذف عند تسجيل الخروج أو حذف الحساب.';

-- سجل العمليات · USR-05, BR-18, NFR-10
CREATE TABLE `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `user_id` BIGINT UNSIGNED NULL,
  `action` VARCHAR(60) NOT NULL COMMENT 'price.update, invoice.cancel …',
  `auditable_type` VARCHAR(60) NOT NULL,
  `auditable_id` BIGINT UNSIGNED NOT NULL,
  `old_values` JSON NULL,
  `new_values` JSON NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_audit_logs_auditable_type_auditable_id` (`auditable_type`, `auditable_id`),
  KEY `ix_audit_logs_user_id_created_at` (`user_id`, `created_at`),
  CONSTRAINT `fk_audit_logs_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='سجل العمليات — كل عملية مهمة. لا يُعدَّل ولا يُحذف من الواجهات.';

-- الإعدادات · USR-06, PDF-04, IVF-04
CREATE TABLE `settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'المعرّف',
  `company_name` VARCHAR(190) NOT NULL,
  `logo_path` VARCHAR(255) NULL,
  `tax_no` VARCHAR(30) NULL COMMENT 'رقم واحد للمجموعة',
  `financial_no` VARCHAR(30) NULL,
  `about_text` TEXT NULL COMMENT '«من نحن»',
  `whatsapp_number` VARCHAR(30) NULL,
  `contact_email` VARCHAR(190) NULL,
  `privacy_policy` MEDIUMTEXT NULL,
  `privacy_updated_at` DATE NULL,
  `updated_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_settings_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='الإعدادات — سطر واحد لبيانات المجموعة المطبوعة ونصوص التطبيق.';

SET FOREIGN_KEY_CHECKS = 1;

-- Seed: packaging units (UNT-09) and commercial registers at launch (IVF-02)
INSERT INTO `units` (`name`,`is_package`,`sort_order`) VALUES ('قطعة',0,1),('علبة',0,2),('دزينة',0,3),('طرد',1,4);
INSERT INTO `commercial_registers` (`number`,`label`) VALUES ('69375','مناخلية 1'),('94539','مناخلية 2 و3'),('85366','زقاق الجن');
