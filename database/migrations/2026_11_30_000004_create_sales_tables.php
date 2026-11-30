<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customers, orders and invoices — docs/bahsas-schema-v1.0.sql, section 4.
 */
return new class extends Migration
{
    public function up(): void
    {
        // CUS-01 – CUS-09, BR-26
        Schema::create('customers', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->string('name', 120);
            $t->string('phone', 30)->comment('يمنع تكرار الزبون');
            $t->string('region', 120)->nullable()->comment('«المقيم في» على الفاتورة');
            $t->string('note', 255)->nullable();
            $t->unsignedBigInteger('user_id')->nullable()->comment('حساب التطبيق المرتبط');
            $t->unsignedBigInteger('created_by')->nullable();
            $this->timestamps($t);
            $t->unique('phone', 'uq_customers_phone');
            $t->unique('user_id', 'uq_customers_user_id');
            $t->index('name', 'ix_customers_name');
            $t->foreign('user_id', 'fk_customers_user_id')->references('id')->on('users');
            $t->foreign('created_by', 'fk_customers_created_by')->references('id')->on('users');
            $t->comment('قائمة الزبائن — قائمة واحدة للمجموعة، والهاتف يميّز كل زبون.');
        });

        // ORD-01 – ORD-11, SCH-04, OFL-03 – OFL-05
        Schema::create('orders', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedInteger('number')->comment('رقم فريد للطلب');
            $t->char('client_uuid', 36)->nullable()->comment('يولده جهاز المندوب لمنع التكرار');
            $t->enum('source', ['customer', 'sales_rep']);
            $t->unsignedBigInteger('customer_user_id')->nullable()->comment('زبون التطبيق');
            $t->unsignedBigInteger('sales_rep_id')->nullable()->comment('المندوب');
            $t->string('customer_name', 120)->nullable()->comment('كما كتبه المندوب');
            $t->string('customer_phone', 30)->nullable()->comment('كما كتبه المندوب');
            $t->unsignedBigInteger('location_id')->nullable()->comment('فارغ = بانتظار التوزيع');
            $t->enum('status', ['awaiting_distribution', 'awaiting_preparation', 'preparing', 'ready', 'out_for_delivery', 'delivered', 'cancelled'])->default('awaiting_preparation');
            $t->string('cancel_reason', 255)->nullable();
            $t->text('note')->nullable();
            $t->dateTime('device_created_at')->nullable()->comment('يحدد محل اليوم، وليس وقت المزامنة');
            $t->timestamp('synced_at')->nullable();
            $this->timestamps($t);
            $t->unique('number', 'uq_orders_number');
            $t->unique('client_uuid', 'uq_orders_client_uuid');
            $t->index(['location_id', 'status'], 'ix_orders_location_id_status');
            $t->index(['sales_rep_id', 'created_at'], 'ix_orders_sales_rep_id_created_at');
            $t->index('customer_user_id', 'ix_orders_customer_user_id');
            $t->foreign('customer_user_id', 'fk_orders_customer_user_id')->references('id')->on('users');
            $t->foreign('sales_rep_id', 'fk_orders_sales_rep_id')->references('id')->on('users');
            $t->foreign('location_id', 'fk_orders_location_id')->references('id')->on('locations');
            $t->comment('الطلبات — طلب زبون أو مندوب. لا يحجز المخزون ولا يخصم منه.');
        });

        // ORD-01, ORD-02, OFL-06
        Schema::create('order_items', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('order_id');
            $t->unsignedBigInteger('variant_id');
            $t->unsignedBigInteger('product_unit_id')->comment('وحدة البيع');
            $t->unsignedInteger('quantity')->comment('بوحدة البيع');
            $t->unsignedInteger('pieces_per_unit');
            $t->decimal('unit_price_usd', 12, 2)->comment('سعر الجملة وقت الطلب');
            $this->timestamps($t);
            $t->index('order_id', 'ix_order_items_order_id');
            $t->foreign('order_id', 'fk_order_items_order_id')->references('id')->on('orders');
            $t->foreign('variant_id', 'fk_order_items_variant_id')->references('id')->on('product_variants');
            $t->foreign('product_unit_id', 'fk_order_items_product_unit_id')->references('id')->on('product_units');
            $t->comment('أسطر الطلب — الأسعار بالجملة للمرجع فقط.');
        });

        // ORD-04, ORD-05, SCH-05
        Schema::create('order_status_history', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('order_id');
            $t->string('status', 30);
            $t->unsignedBigInteger('location_id')->nullable()->comment('عند إعادة التوزيع');
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('note', 255)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['order_id', 'created_at'], 'ix_order_status_history_order_id_created_at');
            $t->foreign('order_id', 'fk_order_status_history_order_id')->references('id')->on('orders');
            $t->foreign('location_id', 'fk_order_status_history_location_id')->references('id')->on('locations');
            $t->foreign('user_id', 'fk_order_status_history_user_id')->references('id')->on('users');
            $t->comment('سجل حالات الطلب — ');
        });

        // BIL-07, IVF-06, IVF-07, BR-07
        Schema::create('invoice_sequences', function (Blueprint $t) {
            $t->unsignedBigInteger('location_id');
            $t->unsignedSmallInteger('year')->comment('2026');
            $t->unsignedInteger('last_number')->default(0)->comment('آخر تسلسل صادر');
            $t->primary(['location_id', 'year']);
            $t->foreign('location_id', 'fk_invoice_sequences_location_id')->references('id')->on('locations');
            $t->comment('تسلسل الفواتير — سطر لكل (محل، سنة). يُقفل داخل عملية الإصدار فلا يتكرر رقم.');
        });

        // BIL-01 – BIL-17, IVF-03 – IVF-09, BR-05, BR-16, BR-17, BR-19
        Schema::create('invoices', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('location_id')->comment('المحل أو المستودع المصدر');
            $t->unsignedSmallInteger('year');
            $t->unsignedInteger('sequence');
            $t->char('number', 7)->comment('خانتا السنة + خمس للتسلسل: 2600001');
            $t->unsignedBigInteger('order_id')->nullable()->comment('الطلب لا يتحوّل مرتين');
            $t->unsignedBigInteger('customer_id')->nullable()->comment('فارغ للبيع العابر');
            $t->enum('currency', ['USD', 'SYP'])->default('USD');
            $t->decimal('exchange_rate', 12, 2)->comment('منسوخ لحظة الإصدار');
            $t->string('commercial_register_no', 30)->nullable()->comment('منسوخ');
            $t->string('tax_no', 30)->nullable()->comment('منسوخ');
            $t->string('financial_no', 30)->nullable()->comment('منسوخ');
            $t->decimal('subtotal', 15, 2)->comment('مجموع الأسطر بعد حسوماتها');
            $t->decimal('note_discounts_total', 15, 2)->default(0)->comment('أسطر الحسم التوضيحية');
            $t->enum('discount_type', ['percent', 'amount'])->nullable()->comment('حسم الفاتورة');
            $t->decimal('discount_value', 12, 2)->default(0);
            $t->decimal('discount_amount', 15, 2)->default(0)->comment('ومنه فرق تعديل الصافي يدويًا');
            $t->decimal('previous_balance', 15, 2)->default(0);
            $t->string('previous_balance_note', 255)->nullable();
            $t->decimal('net_total', 15, 2)->comment('بعملة الفاتورة؛ الليرة مقرّبة لأقرب 100');
            $t->decimal('net_total_syp', 15, 0)->nullable()->comment('لفاتورة الدولار: الصافي × السعر لأقرب 100');
            $t->enum('payment_status', ['pending_posting', 'cash', 'transfer', 'in_ledger', 'partially_paid'])->default('pending_posting')->comment('للمتابعة فقط');
            $t->string('status_note', 255)->nullable();
            $t->boolean('is_cancelled')->default(false);
            $t->string('cancel_reason', 255)->nullable();
            $t->unsignedBigInteger('cancelled_by')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->boolean('negative_stock_approved')->default(false)->comment('موافقة البيع بلا رصيد');
            $t->unsignedBigInteger('issued_by');
            $t->timestamp('issued_at')->useCurrent();
            $this->timestamps($t);
            $t->unique('order_id', 'uq_invoices_order_id');
            $t->unique(['location_id', 'year', 'sequence'], 'uq_invoices_location_id_year_sequence');
            $t->index('number', 'ix_invoices_number');
            $t->index(['customer_id', 'issued_at'], 'ix_invoices_customer_id_issued_at');
            $t->index(['location_id', 'issued_at'], 'ix_invoices_location_id_issued_at');
            $t->index('payment_status', 'ix_invoices_payment_status');
            $t->foreign('location_id', 'fk_invoices_location_id')->references('id')->on('locations');
            $t->foreign('order_id', 'fk_invoices_order_id')->references('id')->on('orders');
            $t->foreign('customer_id', 'fk_invoices_customer_id')->references('id')->on('customers');
            $t->foreign('cancelled_by', 'fk_invoices_cancelled_by')->references('id')->on('users');
            $t->foreign('issued_by', 'fk_invoices_issued_by')->references('id')->on('users');
            $t->comment('الفواتير — مستند البيع. تُنسخ إليه الأسعار وسعر الصرف والسجل والرقم الضريبي لحظة الإصدار.');
        });

        // BIL-02, BIL-03, PRC-11 – PRC-13, IVF-10, BR-25
        Schema::create('invoice_items', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('invoice_id');
            $t->enum('line_type', ['item', 'discount_note'])->default('item');
            $t->unsignedBigInteger('variant_id')->nullable();
            $t->unsignedBigInteger('product_unit_id')->nullable();
            $t->string('description', 255)->comment('اسم المنتج أو «حسم على المثقب»');
            $t->string('variant_name', 80)->nullable()->comment('منسوخ');
            $t->string('unit_name', 40)->nullable()->comment('منسوخ');
            $t->string('origin', 60)->nullable()->comment('منسوخ');
            $t->unsignedInteger('pieces_per_unit')->nullable()->comment('منسوخ');
            $t->unsignedInteger('quantity')->nullable()->comment('بوحدة البيع');
            $t->decimal('wholesale_price', 15, 2)->nullable()->comment('بعملة الفاتورة');
            $t->enum('markup_type', ['percent', 'amount'])->nullable()->comment('إضافة المفرق');
            $t->decimal('markup_value', 12, 2)->default(0)->comment('صفر أو أكثر');
            $t->decimal('final_unit_price', 15, 2)->nullable()->comment('الجملة + الإضافة، وهو المطبوع');
            $t->enum('line_discount_type', ['percent', 'amount'])->nullable();
            $t->decimal('line_discount_value', 12, 2)->default(0);
            $t->decimal('line_total', 15, 2)->comment('سالب لسطر الحسم التوضيحي');
            $t->smallInteger('sort_order')->default(0);
            $this->timestamps($t);
            $t->index('invoice_id', 'ix_invoice_items_invoice_id');
            $t->index('variant_id', 'ix_invoice_items_variant_id');
            $t->foreign('invoice_id', 'fk_invoice_items_invoice_id')->references('id')->on('invoices');
            $t->foreign('variant_id', 'fk_invoice_items_variant_id')->references('id')->on('product_variants');
            $t->foreign('product_unit_id', 'fk_invoice_items_product_unit_id')->references('id')->on('product_units');
            $t->comment('أسطر الفاتورة — صنف أو سطر حسم توضيحي. سعر الجملة والإضافة محفوظان منفصلين، ويُطبع السعر النهائي فقط.');
        });

        // BIL-10, BIL-12
        Schema::create('invoice_revisions', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('invoice_id');
            $t->enum('action', ['edit', 'cancel']);
            $t->json('old_snapshot');
            $t->json('new_snapshot')->nullable();
            $t->string('reason', 255);
            $t->unsignedBigInteger('user_id');
            $t->timestamp('created_at')->useCurrent();
            $t->index(['invoice_id', 'created_at'], 'ix_invoice_revisions_invoice_id_created_at');
            $t->foreign('invoice_id', 'fk_invoice_revisions_invoice_id')->references('id')->on('invoices');
            $t->foreign('user_id', 'fk_invoice_revisions_user_id')->references('id')->on('users');
            $t->comment('سجل تعديل الفواتير — النسخة القديمة والجديدة والسبب لكل تعديل أو إلغاء.');
        });

        // RET-01 – RET-05, BR-08, BR-23
        Schema::create('returns', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedInteger('number');
            $t->unsignedBigInteger('invoice_id');
            $t->unsignedBigInteger('location_id')->comment('= محل الفاتورة دائمًا');
            $t->enum('currency', ['USD', 'SYP'])->comment('عملة الفاتورة الأصلية');
            $t->decimal('total_amount', 15, 2);
            $t->string('reason', 255)->nullable();
            $t->unsignedBigInteger('created_by');
            $this->timestamps($t);
            $t->unique('number', 'uq_returns_number');
            $t->index('invoice_id', 'ix_returns_invoice_id');
            $t->foreign('invoice_id', 'fk_returns_invoice_id')->references('id')->on('invoices');
            $t->foreign('location_id', 'fk_returns_location_id')->references('id')->on('locations');
            $t->foreign('created_by', 'fk_returns_created_by')->references('id')->on('users');
            $t->comment('المرتجعات — مرتبط بفاتورة أصلية، وبضاعته تعود لمحل الفاتورة فقط.');
        });

        // RET-02, RET-04, BR-08
        Schema::create('return_items', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('return_id');
            $t->unsignedBigInteger('invoice_item_id');
            $t->unsignedInteger('quantity')->comment('بوحدة البيع');
            $t->unsignedInteger('qty_pieces');
            $t->decimal('unit_refund_price', 15, 2)->comment('السعر النهائي بعد الحسومات بالتناسب');
            $t->decimal('line_total', 15, 2);
            $t->index('invoice_item_id', 'ix_return_items_invoice_item_id');
            $t->foreign('return_id', 'fk_return_items_return_id')->references('id')->on('returns');
            $t->foreign('invoice_item_id', 'fk_return_items_invoice_item_id')->references('id')->on('invoice_items');
            $t->comment('أسطر المرتجع — مرتبطة بسطر الفاتورة، ومجموعها لا يتجاوز الكمية المباعة.');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_items');
        Schema::dropIfExists('returns');
        Schema::dropIfExists('invoice_revisions');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('invoice_sequences');
        Schema::dropIfExists('order_status_history');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('customers');
    }

    private function timestamps(Blueprint $t): void
    {
        $t->timestamp('created_at')->nullable()->useCurrent();
        $t->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
    }
};
