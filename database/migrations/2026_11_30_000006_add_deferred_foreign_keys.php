<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foreign keys that reference tables created in a later section
 * (the schema file creates them with FOREIGN_KEY_CHECKS = 0).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collections', function (Blueprint $t) {
            $t->foreign('container_id', 'fk_collections_container_id')->references('id')->on('containers');
        });

        Schema::table('supply_requests', function (Blueprint $t) {
            $t->foreign('invoice_id', 'fk_supply_requests_invoice_id')->references('id')->on('invoices');
            $t->foreign('order_id', 'fk_supply_requests_order_id')->references('id')->on('orders');
        });
    }

    public function down(): void
    {
        Schema::table('supply_requests', function (Blueprint $t) {
            $t->dropForeign('fk_supply_requests_order_id');
            $t->dropForeign('fk_supply_requests_invoice_id');
        });

        Schema::table('collections', function (Blueprint $t) {
            $t->dropForeign('fk_collections_container_id');
        });
    }
};
