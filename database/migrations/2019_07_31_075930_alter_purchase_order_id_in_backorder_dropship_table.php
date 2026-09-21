<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterPurchaseOrderIdInBackorderDropshipTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('backorder_dropship', function (Blueprint $table) {
            $table->foreign('purchase_order_id')->references('id')->on('purchase_orders');
            DB::statement('ALTER TABLE backorder_dropship Modify purchase_order_id INT UNSIGNED NOT NULL');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('backorder_dropship', function (Blueprint $table) {
            $table->dropForeign(['purchase_order_id']);
            DB::statement('ALTER TABLE backorder_dropship Modify purchase_order_id INT UNSIGNED DEFAULT NULL');
        });
    }
}
