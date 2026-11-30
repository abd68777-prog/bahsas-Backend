<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * System tables — docs/bahsas-schema-v1.0.sql, section 5.
 *
 * Note: `notifications` is the NTF table from the schema, NOT Laravel's
 * database-notification table. Do not use Laravel's `database` notification
 * channel or the Notifiable trait's notifications() relation against it.
 */
return new class extends Migration
{
    public function up(): void
    {
        // USR-03, USR-07
        Schema::create('favorites', function (Blueprint $t) {
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('product_id');
            $t->timestamp('created_at')->useCurrent();
            $t->primary(['user_id', 'product_id']);
            $t->foreign('user_id', 'fk_favorites_user_id')->references('id')->on('users');
            $t->foreign('product_id', 'fk_favorites_product_id')->references('id')->on('products');
            $t->comment('المفضلة — تُحذف مع حساب الزبون.');
        });

        // NTF-01 – NTF-07
        Schema::create('notifications', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('user_id')->comment('المستلم');
            $t->string('type', 40)->comment('new_order, low_stock, supply_result …');
            $t->string('title', 190);
            $t->string('body', 500)->nullable()->comment('دون بيانات شخصية');
            $t->json('data')->nullable()->comment('المستند المرتبط');
            $t->enum('channel', ['push', 'panel']);
            $t->timestamp('read_at')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['user_id', 'read_at'], 'ix_notifications_user_id_read_at');
            $t->foreign('user_id', 'fk_notifications_user_id')->references('id')->on('users');
            $t->comment('الإشعارات — إشعارات Push وتنبيهات اللوحة الواردة في NTF فقط.');
        });

        // NTF, USR-07
        Schema::create('device_tokens', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('user_id');
            $t->string('token', 255);
            $t->enum('platform', ['ios', 'android']);
            $t->timestamp('last_seen_at')->nullable();
            $this->timestamps($t);
            $t->unique('token', 'uq_device_tokens_token');
            $t->foreign('user_id', 'fk_device_tokens_user_id')->references('id')->on('users');
            $t->comment('رموز الأجهزة — تُحذف عند تسجيل الخروج أو حذف الحساب.');
        });

        // USR-05, BR-18, NFR-10
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('action', 60)->comment('price.update, invoice.cancel …');
            $t->string('auditable_type', 60);
            $t->unsignedBigInteger('auditable_id');
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['auditable_type', 'auditable_id'], 'ix_audit_logs_auditable_type_auditable_id');
            $t->index(['user_id', 'created_at'], 'ix_audit_logs_user_id_created_at');
            $t->foreign('user_id', 'fk_audit_logs_user_id')->references('id')->on('users');
            $t->comment('سجل العمليات — كل عملية مهمة. لا يُعدَّل ولا يُحذف من الواجهات.');
        });

        // USR-06, PDF-04, IVF-04
        Schema::create('settings', function (Blueprint $t) {
            $t->id()->comment('المعرّف');
            $t->string('company_name', 190);
            $t->string('logo_path', 255)->nullable();
            $t->string('tax_no', 30)->nullable()->comment('رقم واحد للمجموعة');
            $t->string('financial_no', 30)->nullable();
            $t->text('about_text')->nullable()->comment('«من نحن»');
            $t->string('whatsapp_number', 30)->nullable();
            $t->string('contact_email', 190)->nullable();
            $t->mediumText('privacy_policy')->nullable();
            $t->date('privacy_updated_at')->nullable();
            $t->unsignedBigInteger('updated_by')->nullable();
            $this->timestamps($t);
            $t->foreign('updated_by', 'fk_settings_updated_by')->references('id')->on('users');
            $t->comment('الإعدادات — سطر واحد لبيانات المجموعة المطبوعة ونصوص التطبيق.');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('device_tokens');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('favorites');
    }

    private function timestamps(Blueprint $t): void
    {
        $t->timestamp('created_at')->nullable()->useCurrent();
        $t->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
    }
};
