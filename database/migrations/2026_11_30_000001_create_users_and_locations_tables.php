<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Users and locations — docs/bahsas-schema-v1.0.sql, section 1.
 * Must match the schema file literally (CLAUDE.md §9).
 */
return new class extends Migration
{
    public function up(): void
    {
        // IVF-01, IVF-02
        Schema::create('commercial_registers', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->string('number', 30)->comment('مثل 94539');
            $t->string('label', 120)->nullable()->comment('وصف داخلي');
            $this->timestamps($t);
            $t->unique('number', 'uq_commercial_registers_number');
            $t->comment('السجلات التجارية — سجل تجاري واحد قد يشترك فيه أكثر من محل، مثل مناخلية 2 و3.');
        });

        // LOC-01 – LOC-04
        Schema::create('locations', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->enum('type', ['warehouse', 'shop'])->comment('مستودع أو محل');
            $t->string('name', 120);
            $t->string('address', 255)->nullable();
            $t->string('phones', 120)->nullable()->comment('تُطبع على الفاتورة');
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->unsignedBigInteger('supplying_warehouse_id')->nullable()->comment('المستودع المزوّد الافتراضي للمحل');
            $t->unsignedBigInteger('commercial_register_id')->nullable()->comment('للمحل فقط');
            $t->boolean('is_active')->default(true)->comment('الإيقاف المؤقت مع حفظ السجلات');
            $t->smallInteger('sort_order')->default(0);
            $this->timestamps($t);
            $t->index(['type', 'is_active'], 'ix_locations_type_is_active');
            $t->foreign('supplying_warehouse_id', 'fk_locations_supplying_warehouse_id')->references('id')->on('locations');
            $t->foreign('commercial_register_id', 'fk_locations_commercial_register_id')->references('id')->on('commercial_registers');
            $t->comment('المواقع — المستودعات والمحلات، ولكل منها رصيد مستقل.');
        });

        // USR-01, USR-03, USR-07, USR-09
        Schema::create('users', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->string('clerk_user_id', 64)->nullable()->comment('معرّف Clerk، يُفرَّغ عند حذف حساب الزبون');
            $t->string('name', 120)->nullable()->comment('يُفرَّغ عند حذف حساب الزبون');
            $t->string('email', 190)->nullable()->comment('فريد لكل حساب');
            $t->string('phone', 30)->nullable()->comment('للزبون إلزامي في التطبيق');
            $t->enum('role', ['owner', 'admin', 'warehouse_manager', 'warehouse_worker', 'shop_owner', 'sales_rep', 'customer'])->comment('الأدوار السبعة');
            $t->unsignedBigInteger('location_id')->nullable()->comment('المستودع لمسؤوله وعامله، والمحل لصاحبه');
            $t->enum('status', ['active', 'suspended', 'deleted'])->default('active')->comment('الموقوف تُبطل جلساته في Clerk');
            $t->timestamp('last_sync_at')->nullable()->comment('آخر مزامنة للمندوب (حد 24 ساعة)');
            $t->unsignedBigInteger('created_by')->nullable()->comment('المالك الذي أنشأ حساب الموظف');
            $t->timestamp('deleted_at')->nullable()->comment('وقت حذف حساب الزبون');
            $this->timestamps($t);
            $t->unique('clerk_user_id', 'uq_users_clerk_user_id');
            $t->unique('email', 'uq_users_email');
            $t->index(['role', 'status'], 'ix_users_role_status');
            $t->foreign('location_id', 'fk_users_location_id')->references('id')->on('locations');
            $t->foreign('created_by', 'fk_users_created_by')->references('id')->on('users');
            $t->comment('المستخدمون — كل حسابات النظام بأدوارها السبعة. كلمة المرور في Clerk، والدور والموقع هنا.');
        });

        // LOC-05, BR-12
        Schema::create('location_availability', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('location_id');
            $t->enum('status', ['available', 'unavailable']);
            $t->dateTime('starts_at')->nullable()->comment('من');
            $t->dateTime('ends_at')->nullable()->comment('إلى، فارغ يعني حتى إشعار آخر');
            $t->string('reason', 255)->nullable();
            $t->unsignedBigInteger('created_by');
            $this->timestamps($t);
            $t->index(['location_id', 'starts_at'], 'ix_location_availability_location_id_starts_at');
            $t->foreign('location_id', 'fk_location_availability_location_id')->references('id')->on('locations');
            $t->foreign('created_by', 'fk_location_availability_created_by')->references('id')->on('users');
            $t->comment('توفر المحلات — فترات «غير متوفر» للمحل (صيانة مثلًا). المحل غير المتوفر لا يظهر للزبون ولا يستقبل طلبات.');
        });

        // SCH-01, SCH-02
        Schema::create('distribution_schedule', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedTinyInteger('weekday')->comment('0 السبت … 6 الجمعة');
            $t->unsignedBigInteger('location_id')->comment('محل اليوم');
            $t->unsignedBigInteger('updated_by')->nullable();
            $this->timestamps($t);
            $t->unique('weekday', 'uq_distribution_schedule_weekday');
            $t->foreign('location_id', 'fk_distribution_schedule_location_id')->references('id')->on('locations');
            $t->foreign('updated_by', 'fk_distribution_schedule_updated_by')->references('id')->on('users');
            $t->comment('جدول التوزيع — محل واحد لكل يوم من أيام الأسبوع، وجدول واحد لكل المندوبين.');
        });

        // SCH-03
        Schema::create('schedule_exceptions', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->date('date');
            $t->unsignedBigInteger('location_id')->comment('المحل البديل');
            $t->unsignedBigInteger('created_by');
            $this->timestamps($t);
            $t->unique('date', 'uq_schedule_exceptions_date');
            $t->foreign('location_id', 'fk_schedule_exceptions_location_id')->references('id')->on('locations');
            $t->foreign('created_by', 'fk_schedule_exceptions_created_by')->references('id')->on('users');
            $t->comment('استثناءات الجدول — تبديل محل يوم محدد، ويتقدم على الجدول الأسبوعي.');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_exceptions');
        Schema::dropIfExists('distribution_schedule');
        Schema::dropIfExists('location_availability');
        Schema::dropIfExists('users');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('commercial_registers');
    }

    /** created_at / updated_at exactly as in the schema file (DB-side defaults). */
    private function timestamps(Blueprint $t): void
    {
        $t->timestamp('created_at')->nullable()->useCurrent();
        $t->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
    }
};
