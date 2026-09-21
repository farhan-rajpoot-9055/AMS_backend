<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBooksPlatformTypeFieldInPurchaseOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('platform_type')->nullable()->after('warehouse_id');
        });

        Schema::table('purchase_order_item_details', function (Blueprint $table) {
            $table->string('platform_type')->nullable()->after('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn('platform_type');
        });
        Schema::table('purchase_order_item_details', function (Blueprint $table) {
            $table->dropColumn('platform_type');
        });
    }
}
