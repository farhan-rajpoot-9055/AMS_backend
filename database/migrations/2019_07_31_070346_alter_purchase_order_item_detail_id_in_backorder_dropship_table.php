<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterPurchaseOrderItemDetailIdInBackorderDropshipTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        Schema::table('backorder_dropship', function (Blueprint $table) {
            DB::statement('ALTER TABLE backorder_dropship Modify purchase_order_item_detail_id INT UNSIGNED NOT NULL');
        });
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::disableForeignKeyConstraints();
        Schema::table('backorder_dropship', function (Blueprint $table) {
            DB::statement('ALTER TABLE backorder_dropship Modify purchase_order_item_detail_id INT UNSIGNED DEFAULT NULL');
        });
        Schema::enableForeignKeyConstraints();
    }
}
