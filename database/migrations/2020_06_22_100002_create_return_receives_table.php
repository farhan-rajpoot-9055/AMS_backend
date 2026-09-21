<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateReturnReceivesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('return_receives', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sale_order_id')->unsigned();
            $table->integer('sales_return_id')->unsigned();
            $table->integer('customer_id')->unsigned();
            $table->integer('created_by')->unsigned();
            $table->integer('organization_id')->unsigned();
            $table->string('return_receive_status')->default("draft")->nullable();
            $table->dateTime('return_receive_date');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::drop('return_receives');
    }
}
