<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropExtraStatusColumnsFromEstimatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasColumn('estimates', 'backorder_status')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->dropColumn('backorder_status');
            });
        }
        if (Schema::hasColumn('estimates', 'dropship_status')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->dropColumn('dropship_status');
            });
        }
        if (Schema::hasColumn('estimates', 'package_status')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->dropColumn('package_status');
            });
        }
        if (Schema::hasColumn('estimates', 'shipment_status')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->dropColumn('shipment_status');
            });
        }
        if (!Schema::hasColumn('estimates', 'sales_order_status')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->string('sales_order_status')->after('invoice_status');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (!Schema::hasColumn('estimates', 'backorder_status')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->enum('backorder_status', ['backordered', 'partially backordered'])->nullable()->after('terms_and_condition');
            });
        }
        if (!Schema::hasColumn('estimates', 'dropship_status')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->enum('dropship_status', ['dropshipped', 'partially dropshipped'])->nullable()->after('backorder_status');
            });
        }
        if (!Schema::hasColumn('estimates', 'package_status')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->enum('package_status', ['packed', 'partially packed'])->nullable()->after('invoice_status');
            });
        }
        if (!Schema::hasColumn('estimates', 'shipment_status')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->enum('shipment_status', ['delivered', 'partially delivered'])->nullable()->after('display_name');
            });
        }
        if (Schema::hasColumn('estimates', 'sales_order_status')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->dropColumn('sales_order_status');
            });
        }
    }
}
