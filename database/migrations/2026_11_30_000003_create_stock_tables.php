<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stock and goods movement — docs/bahsas-schema-v1.0.sql, section 3.
 * supply_requests.invoice_id / order_id get their FKs in the deferred-FK migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        // INV-01, INV-03, INV-08, INV-10, BR-04
        Schema::create('stock_balances', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('variant_id');
            $t->unsignedBigInteger('location_id');
            $t->integer('qty_pieces')->default(0)->comment('قد يكون سالبًا في المحل فقط');
            $t->unsignedInteger('min_qty')->default(0)->comment('الحد الأدنى لهذا الموقع');
            $t->timestamp('updated_at')->useCurrent();
            $t->unique(['variant_id', 'location_id'], 'uq_stock_balances_variant_id_location_id');
            $t->index(['location_id', 'qty_pieces'], 'ix_stock_balances_location_id_qty_pieces');
            $t->foreign('variant_id', 'fk_stock_balances_variant_id')->references('id')->on('product_variants');
            $t->foreign('location_id', 'fk_stock_balances_location_id')->references('id')->on('locations');
            $t->comment('الأرصدة — رصيد كل مقاس في كل موقع بالقطع. يُحدَّث مع الحركة في عملية واحدة، وقد يكون سالبًا في المحل فقط.');
        });

        // INV-02, BR-06, BR-18, NFR-05
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->enum('type', ['opening', 'container_in', 'transfer_out', 'transfer_in', 'transfer_cancel', 'sale', 'invoice_edit', 'invoice_cancel', 'return', 'stocktake_adjust'])->comment('أنواع الحركة العشرة');
            $t->unsignedBigInteger('variant_id');
            $t->unsignedBigInteger('location_id');
            $t->integer('qty_pieces')->comment('+ إدخال، − إخراج');
            $t->integer('balance_after')->comment('الرصيد بعد الحركة، للتدقيق');
            $t->string('reference_type', 40)->comment('invoice, transfer, container, return, stocktake');
            $t->unsignedBigInteger('reference_id')->comment('معرّف المستند المسبب');
            $t->boolean('negative_approved')->default(false)->comment('موافقة البيع بلا رصيد');
            $t->unsignedBigInteger('user_id');
            $t->timestamp('created_at')->useCurrent();
            $t->index(['location_id', 'variant_id', 'created_at'], 'ix_stock_movements_location_id_variant_id_created_at');
            $t->index(['reference_type', 'reference_id'], 'ix_stock_movements_reference_type_reference_id');
            $t->index(['type', 'created_at'], 'ix_stock_movements_type_created_at');
            $t->foreign('variant_id', 'fk_stock_movements_variant_id')->references('id')->on('product_variants');
            $t->foreign('location_id', 'fk_stock_movements_location_id')->references('id')->on('locations');
            $t->foreign('user_id', 'fk_stock_movements_user_id')->references('id')->on('users');
            $t->comment('الحركات — كل تغيير على رصيد. لا تُعدَّل ولا تُحذف، ومجموعها يعيد بناء الرصيد.');
        });

        // CNT-01 – CNT-06
        Schema::create('containers', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->string('number', 60)->comment('الاسم أو الرقم');
            $t->date('arrival_date');
            $t->unsignedBigInteger('warehouse_id')->comment('المستودع المستلم');
            $t->enum('status', ['draft', 'confirmed'])->default('draft');
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('created_by');
            $t->unsignedBigInteger('confirmed_by')->nullable();
            $t->timestamp('confirmed_at')->nullable();
            $this->timestamps($t);
            $t->index(['warehouse_id', 'status'], 'ix_containers_warehouse_id_status');
            $t->foreign('warehouse_id', 'fk_containers_warehouse_id')->references('id')->on('locations');
            $t->foreign('created_by', 'fk_containers_created_by')->references('id')->on('users');
            $t->foreign('confirmed_by', 'fk_containers_confirmed_by')->references('id')->on('users');
            $t->comment('الحاويات — شحنة واردة. تُحفظ مسودة ثم تُؤكَّد، ولا تُعدَّل بعد التأكيد.');
        });

        // CNT-02, UNT-05
        Schema::create('container_items', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('container_id');
            $t->unsignedBigInteger('variant_id');
            $t->unsignedInteger('packages')->default(0)->comment('عدد الطرود');
            $t->unsignedInteger('loose_pieces')->default(0)->comment('القطع الفرط');
            $t->unsignedInteger('qty_pieces')->comment('المجموع بالقطع');
            $t->unsignedBigInteger('created_by');
            $this->timestamps($t);
            $t->index('container_id', 'ix_container_items_container_id');
            $t->foreign('container_id', 'fk_container_items_container_id')->references('id')->on('containers');
            $t->foreign('variant_id', 'fk_container_items_variant_id')->references('id')->on('product_variants');
            $t->foreign('created_by', 'fk_container_items_created_by')->references('id')->on('users');
            $t->comment('أسطر الحاوية — الكمية كما أُدخلت (طرود وقطع فرط) ومجموعها بالقطع.');
        });

        // REQ-01 – REQ-10, BR-20
        Schema::create('supply_requests', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedInteger('number');
            $t->unsignedBigInteger('requesting_location_id')->comment('المحل أو المستودع الطالب');
            $t->unsignedBigInteger('supplying_warehouse_id')->comment('المزوّد الافتراضي للطالب');
            $t->enum('status', ['new', 'preparing', 'prepared', 'fulfilled', 'partially_fulfilled', 'unavailable', 'cancelled'])->default('new')->comment('الحالات السبع');
            $t->unsignedBigInteger('invoice_id')->nullable()->comment('إن اقتُرح من فاتورة ناقصة');
            $t->unsignedBigInteger('order_id')->nullable()->comment('أو من طلب زبون');
            $t->text('note')->nullable();
            $t->unsignedBigInteger('created_by');
            $this->timestamps($t);
            $t->unique('number', 'uq_supply_requests_number');
            $t->index(['supplying_warehouse_id', 'status'], 'ix_supply_requests_supplying_warehouse_id_status');
            $t->index(['requesting_location_id', 'status'], 'ix_supply_requests_requesting_location_id_status');
            $t->foreign('requesting_location_id', 'fk_supply_requests_requesting_location_id')->references('id')->on('locations');
            $t->foreign('supplying_warehouse_id', 'fk_supply_requests_supplying_warehouse_id')->references('id')->on('locations');
            $t->foreign('created_by', 'fk_supply_requests_created_by')->references('id')->on('users');
            $t->comment('طلبات التزويد — طلب من محل أو مستودع لمستودع مزوّد. العامل يجهّز والمسؤول ينفّذ.');
        });

        // REQ-01, REQ-04, REQ-05
        Schema::create('supply_request_items', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('supply_request_id');
            $t->unsignedBigInteger('variant_id');
            $t->unsignedInteger('requested_qty_pieces');
            $t->enum('availability', ['full', 'partial', 'unavailable'])->nullable()->comment('يحدده مسؤول المستودع');
            $t->unsignedInteger('fulfilled_qty_pieces')->default(0)->comment('ضمن رصيد المستودع');
            $t->index('supply_request_id', 'ix_supply_request_items_supply_request_id');
            $t->foreign('supply_request_id', 'fk_supply_request_items_supply_request_id')->references('id')->on('supply_requests');
            $t->foreign('variant_id', 'fk_supply_request_items_variant_id')->references('id')->on('product_variants');
            $t->comment('أسطر طلب التزويد — المطلوب، وقرار المسؤول لكل صنف، والمنفَّذ.');
        });

        // REQ-06, REQ-10
        Schema::create('supply_request_status_history', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('supply_request_id');
            $t->string('status', 30);
            $t->unsignedBigInteger('user_id');
            $t->timestamp('created_at')->useCurrent();
            $t->index(['supply_request_id', 'created_at'], 'ix_supply_request_status_history_supply_request_id_created_at');
            $t->foreign('supply_request_id', 'fk_supply_request_status_history_supply_request_id')->references('id')->on('supply_requests');
            $t->foreign('user_id', 'fk_supply_request_status_history_user_id')->references('id')->on('users');
            $t->comment('سجل حالات التزويد — من غيّر الحالة ومتى، ومنه «قيد التجهيز» و«تم التجهيز» من العامل.');
        });

        // TRF-01 – TRF-07
        Schema::create('transfers', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedInteger('number')->comment('رقم تسلسلي');
            $t->unsignedBigInteger('source_location_id');
            $t->unsignedBigInteger('destination_location_id');
            $t->unsignedBigInteger('supply_request_id')->nullable()->comment('إن كان تنفيذًا لطلب تزويد');
            $t->enum('status', ['confirmed', 'cancelled'])->default('confirmed');
            $t->unsignedBigInteger('created_by');
            $t->unsignedBigInteger('cancelled_by')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancel_reason', 255)->nullable()->comment('إلزامي عند الإلغاء');
            $this->timestamps($t);
            $t->unique('number', 'uq_transfers_number');
            $t->index(['source_location_id', 'created_at'], 'ix_transfers_source_location_id_created_at');
            $t->index(['destination_location_id', 'created_at'], 'ix_transfers_destination_location_id_created_at');
            $t->foreign('source_location_id', 'fk_transfers_source_location_id')->references('id')->on('locations');
            $t->foreign('destination_location_id', 'fk_transfers_destination_location_id')->references('id')->on('locations');
            $t->foreign('supply_request_id', 'fk_transfers_supply_request_id')->references('id')->on('supply_requests');
            $t->foreign('created_by', 'fk_transfers_created_by')->references('id')->on('users');
            $t->foreign('cancelled_by', 'fk_transfers_cancelled_by')->references('id')->on('users');
            $t->comment('مستندات النقل — نقل فوري بين موقعين دون حالة «في الطريق». الإلغاء يعيد الكميات بحركتين.');
        });

        // TRF-02, TRF-04
        Schema::create('transfer_items', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('transfer_id');
            $t->unsignedBigInteger('variant_id');
            $t->unsignedInteger('qty_pieces');
            $t->decimal('wholesale_price_usd', 12, 2)->comment('سعر القطعة بالجملة للمرجع على المستند');
            $t->index('transfer_id', 'ix_transfer_items_transfer_id');
            $t->foreign('transfer_id', 'fk_transfer_items_transfer_id')->references('id')->on('transfers');
            $t->foreign('variant_id', 'fk_transfer_items_variant_id')->references('id')->on('product_variants');
            $t->comment('أسطر النقل — ');
        });

        // STK-01 – STK-06
        Schema::create('stocktakes', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('location_id');
            $t->enum('scope', ['full', 'category']);
            $t->unsignedBigInteger('category_id')->nullable();
            $t->enum('source', ['manual', 'excel'])->default('manual')->comment('Excel من الويب فقط');
            $t->enum('status', ['draft', 'confirmed', 'cancelled'])->default('draft');
            $t->unsignedBigInteger('created_by');
            $t->unsignedBigInteger('confirmed_by')->nullable();
            $t->timestamp('confirmed_at')->nullable();
            $this->timestamps($t);
            $t->index(['location_id', 'status'], 'ix_stocktakes_location_id_status');
            $t->foreign('location_id', 'fk_stocktakes_location_id')->references('id')->on('locations');
            $t->foreign('category_id', 'fk_stocktakes_category_id')->references('id')->on('categories');
            $t->foreign('created_by', 'fk_stocktakes_created_by')->references('id')->on('users');
            $t->foreign('confirmed_by', 'fk_stocktakes_confirmed_by')->references('id')->on('users');
            $t->comment('الجرد — جرد كامل أو لتصنيف لموقع واحد. الفروقات تُحسب لحظة تأكيد التسوية.');
        });

        // STK-02, STK-03
        Schema::create('stocktake_items', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('stocktake_id');
            $t->unsignedBigInteger('variant_id');
            $t->unsignedInteger('counted_packages')->default(0);
            $t->unsignedInteger('counted_loose')->default(0);
            $t->integer('counted_qty_pieces')->comment('العد الفعلي بالقطع');
            $t->integer('system_qty_pieces')->nullable()->comment('رصيد النظام لحظة التأكيد');
            $t->integer('difference_pieces')->nullable()->comment('العد − النظام');
            $t->unique(['stocktake_id', 'variant_id'], 'uq_stocktake_items_stocktake_id_variant_id');
            $t->foreign('stocktake_id', 'fk_stocktake_items_stocktake_id')->references('id')->on('stocktakes');
            $t->foreign('variant_id', 'fk_stocktake_items_variant_id')->references('id')->on('product_variants');
            $t->comment('أسطر الجرد — ');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocktake_items');
        Schema::dropIfExists('stocktakes');
        Schema::dropIfExists('transfer_items');
        Schema::dropIfExists('transfers');
        Schema::dropIfExists('supply_request_status_history');
        Schema::dropIfExists('supply_request_items');
        Schema::dropIfExists('supply_requests');
        Schema::dropIfExists('container_items');
        Schema::dropIfExists('containers');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_balances');
    }

    private function timestamps(Blueprint $t): void
    {
        $t->timestamp('created_at')->nullable()->useCurrent();
        $t->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
    }
};
