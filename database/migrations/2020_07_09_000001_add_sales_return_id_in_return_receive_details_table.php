<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddSalesReturnIdInReturnReceiveDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('return_receive_details', function (Blueprint $table) {
            $table->integer('sales_return_id')->unsigned()->after('return_receive_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('return_receive_details', function (Blueprint $table) {
            $table->dropColumn('sales_return_id');
        });
    }
}
