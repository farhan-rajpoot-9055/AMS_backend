<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddInvoiceIdToEstimateItemDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('estimate_item_details', function (Blueprint $table) {
            $table->integer('invoice_id')->unsigned()->nullable()->after('sales_order_item_details_id');
            $table->integer('invoice_item_details_id')->unsigned()->nullable()->after('invoice_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('estimate_item_details', function (Blueprint $table) {
            $table->dropColumn('invoice_id');
            $table->dropColumn('invoice_item_details_id');
        });
    }
}
