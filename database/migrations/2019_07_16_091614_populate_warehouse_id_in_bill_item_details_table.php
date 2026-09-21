<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class PopulateWarehouseIdInBillItemDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("UPDATE bill_item_details
        SET warehouse_id = (SELECT bills.warehouse_id FROM bills
        WHERE bills.id = bill_item_details.bill_id)
        WHERE 1 = 1");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('bill_item_details', function (Blueprint $table) {
            //
        });
    }
}
