<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class DropWarehouseIdFromBillsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropColumn('warehouse_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (config('app.ims_books_shared_db') == false) {
            Schema::table('bills', function (Blueprint $table) {
                $table->integer('warehouse_id')->unsigned()->nullable();
                $table->foreign('warehouse_id')->references('id')->on('warehouses');
            });
        }
    }
}
