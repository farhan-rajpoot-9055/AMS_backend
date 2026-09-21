<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterPurchaseOrderIdInBillReceiveTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        Schema::table('bill_receive', function (Blueprint $table) {
            $table->integer('purchase_order_id')->unsigned()->nullable(false)->change();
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
        Schema::table('bill_receive', function (Blueprint $table) {
            $table->integer('purchase_order_id')->unsigned()->nullable()->change();
        });
        Schema::enableForeignKeyConstraints();
    }
}
