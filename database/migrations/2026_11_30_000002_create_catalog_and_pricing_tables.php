<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catalog and pricing — docs/bahsas-schema-v1.0.sql, section 2.
 * collections.container_id gets its FK in the deferred-FK migration (containers comes later).
 */
return new class extends Migration
{
    public function up(): void
    {
        // CAT-01
        Schema::create('categories', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->string('name', 120);
            $t->string('image_path', 255)->nullable();
            $t->smallInteger('sort_order')->default(0);
            $this->timestamps($t);
            $t->comment('التصنيفات — تصنيفات بمستوى واحد.');
        });

        // UNT-02, UNT-09
        Schema::create('units', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->string('name', 40);
            $t->boolean('is_package')->default(false)->comment('الطرد: وحدة إدخال الكميات وعرض الرصيد');
            $t->smallInteger('sort_order')->default(0);
            $this->timestamps($t);
            $t->unique('name', 'uq_units_name');
            $t->comment('أسماء الوحدات — قائمة يديرها المالك: قطعة، علبة، دزينة، طرد.');
        });

        // CAT-03 – CAT-13, BR-13, BR-22, BR-24
        Schema::create('products', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('category_id');
            $t->string('name', 190)->comment('عربي وأرقام ورموز');
            $t->string('name_en', 190)->nullable()->comment('يُطبع العربي إن كان فارغًا');
            $t->text('description')->nullable();
            $t->string('internal_code', 40)->nullable()->comment('لا يظهر للزبون');
            $t->string('origin', 60)->nullable()->comment('عمود المنشأ في الفاتورة');
            $t->unsignedBigInteger('pricing_unit_id')->comment('الوحدة التي يُحدَّد بها السعر');
            $t->enum('pricing_status', ['pending', 'priced'])->default('pending')->comment('«بانتظار التسعير»');
            $t->boolean('is_archived')->default(false)->comment('بدل الحذف');
            $t->integer('sort_order')->default(0)->comment('الترتيب بالسحب داخل التصنيف');
            $t->text('search_text')->comment('نص مطبَّع دون همزات وتشكيل للبحث');
            $t->unsignedBigInteger('created_by')->comment('من أضافه (مسؤول المستودع مثلًا)');
            $this->timestamps($t);
            $t->unique('internal_code', 'uq_products_internal_code');
            $t->index(['category_id', 'sort_order'], 'ix_products_category_id_sort_order');
            $t->index(['pricing_status', 'is_archived'], 'ix_products_pricing_status_is_archived');
            $t->fullText('search_text', 'ft_products_search_text');
            $t->foreign('category_id', 'fk_products_category_id')->references('id')->on('categories');
            $t->foreign('pricing_unit_id', 'fk_products_pricing_unit_id')->references('id')->on('units');
            $t->foreign('created_by', 'fk_products_created_by')->references('id')->on('users');
            $t->comment('المنتجات — الصنف في الكتالوج. لا يظهر في التطبيق حتى يسعّره المالك.');
        });

        // CAT-03, CAT-08
        Schema::create('product_images', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('product_id');
            $t->string('path', 255);
            $t->string('thumb_path', 255)->comment('للإنترنت البطيء وللمندوب دون إنترنت');
            $t->smallInteger('sort_order')->default(0);
            $this->timestamps($t);
            $t->foreign('product_id', 'fk_product_images_product_id')->references('id')->on('products');
            $t->comment('صور المنتج — الصورة المضغوطة ونسختها المصغرة.');
        });

        // CAT-04, PRC-09, INV-03
        Schema::create('product_variants', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('product_id');
            $t->string('name', 80)->comment('«افتراضي» للمنتج بلا مقاسات');
            $t->string('internal_code', 40)->nullable();
            $t->decimal('cost_price_usd', 12, 2)->nullable()->comment('كلفة القطعة، للمالك فقط');
            $t->unsignedInteger('default_min_qty')->default(0)->comment('الحد الأدنى بالقطع، يُنسخ لكل موقع');
            $t->boolean('is_archived')->default(false);
            $t->smallInteger('sort_order')->default(0);
            $this->timestamps($t);
            $t->unique('internal_code', 'uq_product_variants_internal_code');
            $t->index('product_id', 'ix_product_variants_product_id');
            $t->foreign('product_id', 'fk_product_variants_product_id')->references('id')->on('products');
            $t->comment('المقاسات — نسخة من المنتج لها سعر ومخزون مستقلان. المنتج بلا مقاسات له مقاس افتراضي واحد.');
        });

        // UNT-02 – UNT-08
        Schema::create('product_units', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('product_id');
            $t->unsignedBigInteger('unit_id');
            $t->unsignedInteger('pieces_per_unit')->comment('الدزينة 12، والعلبة والطرد حسب المنتج');
            $t->boolean('is_sellable')->default(true)->comment('مسموحة للبيع');
            $t->timestamp('locked_at')->nullable()->comment('بعد أول حركة مخزون لا يُعدَّل عدد القطع');
            $this->timestamps($t);
            $t->unique(['product_id', 'unit_id'], 'uq_product_units_product_id_unit_id');
            $t->foreign('product_id', 'fk_product_units_product_id')->references('id')->on('products');
            $t->foreign('unit_id', 'fk_product_units_unit_id')->references('id')->on('units');
            $t->comment('وحدات المنتج — الوحدات المفعّلة لكل منتج وعدد القطع فيها، وهو نفسه لكل المقاسات.');
        });

        // PRC-01 – PRC-04, UNT-04
        Schema::create('variant_prices', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('variant_id');
            $t->unsignedBigInteger('product_unit_id');
            $t->decimal('price_usd', 12, 2)->comment('سعر الجملة بالدولار');
            $t->boolean('is_override')->default(false)->comment('1 = سعر خاص لغير وحدة التسعير');
            $t->unsignedBigInteger('updated_by')->comment('المالك فقط');
            $this->timestamps($t);
            $t->unique(['variant_id', 'product_unit_id'], 'uq_variant_prices_variant_id_product_unit_id');
            $t->foreign('variant_id', 'fk_variant_prices_variant_id')->references('id')->on('product_variants');
            $t->foreign('product_unit_id', 'fk_variant_prices_product_unit_id')->references('id')->on('product_units');
            $t->foreign('updated_by', 'fk_variant_prices_updated_by')->references('id')->on('users');
            $t->comment('أسعار الجملة — سطر لسعر وحدة التسعير لكل مقاس، وسطر إضافي فقط للوحدة التي لها سعر خاص. باقي الوحدات تُحسب.');
        });

        // PRC-04, PRC-05
        Schema::create('bulk_price_changes', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->enum('scope', ['category', 'selected']);
            $t->unsignedBigInteger('category_id')->nullable();
            $t->enum('mode', ['percent', 'amount']);
            $t->decimal('value', 10, 2)->comment('موجب للرفع وسالب للخفض');
            $t->unsignedBigInteger('created_by');
            $this->timestamps($t);
            $t->foreign('category_id', 'fk_bulk_price_changes_category_id')->references('id')->on('categories');
            $t->foreign('created_by', 'fk_bulk_price_changes_created_by')->references('id')->on('users');
            $t->comment('التعديلات الجماعية — كل تعديل جماعي بنسبة أو مبلغ، لربط سطوره في سجل الأسعار.');
        });

        // PRC-06, BR-18
        Schema::create('price_history', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('variant_price_id');
            $t->decimal('old_price_usd', 12, 2)->nullable()->comment('فارغ عند أول تسعير');
            $t->decimal('new_price_usd', 12, 2);
            $t->unsignedBigInteger('bulk_change_id')->nullable();
            $t->unsignedBigInteger('changed_by');
            $t->timestamp('created_at')->useCurrent();
            $t->index(['variant_price_id', 'created_at'], 'ix_price_history_variant_price_id_created_at');
            $t->foreign('variant_price_id', 'fk_price_history_variant_price_id')->references('id')->on('variant_prices');
            $t->foreign('bulk_change_id', 'fk_price_history_bulk_change_id')->references('id')->on('bulk_price_changes');
            $t->foreign('changed_by', 'fk_price_history_changed_by')->references('id')->on('users');
            $t->comment('سجل الأسعار — السعر القديم والجديد والمستخدم والوقت.');
        });

        // PRC-10, BR-21
        Schema::create('exchange_rates', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->decimal('rate_syp', 12, 2)->comment('ليرة سورية لكل دولار');
            $t->unsignedBigInteger('created_by');
            $t->timestamp('created_at')->useCurrent();
            $t->index('created_at', 'ix_exchange_rates_created_at');
            $t->foreign('created_by', 'fk_exchange_rates_created_by')->references('id')->on('users');
            $t->comment('سعر الصرف — سجل سعر الدولار بالليرة. آخر سطر هو المعتمد.');
        });

        // CAT-02, CNT-04
        Schema::create('collections', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->string('name', 120);
            $t->unsignedBigInteger('container_id')->nullable()->comment('الحاوية المرتبطة');
            $t->boolean('is_active')->default(true);
            $t->smallInteger('sort_order')->default(0);
            $this->timestamps($t);
            $t->comment('مجموعات العرض — مثل «بضاعة شهر 11»، وقد ترتبط بحاوية.');
        });

        // CAT-02
        Schema::create('collection_product', function (Blueprint $t) {
            $t->unsignedBigInteger('collection_id');
            $t->unsignedBigInteger('product_id');
            $t->smallInteger('sort_order')->default(0);
            $t->primary(['collection_id', 'product_id']);
            $t->foreign('collection_id', 'fk_collection_product_collection_id')->references('id')->on('collections');
            $t->foreign('product_id', 'fk_collection_product_product_id')->references('id')->on('products');
            $t->comment('منتجات المجموعة — علاقة متعدد بمتعدد بين المجموعات والمنتجات.');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_product');
        Schema::dropIfExists('collections');
        Schema::dropIfExists('exchange_rates');
        Schema::dropIfExists('price_history');
        Schema::dropIfExists('bulk_price_changes');
        Schema::dropIfExists('variant_prices');
        Schema::dropIfExists('product_units');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('products');
        Schema::dropIfExists('units');
        Schema::dropIfExists('categories');
    }

    private function timestamps(Blueprint $t): void
    {
        $t->timestamp('created_at')->nullable()->useCurrent();
        $t->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
    }
};
