<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCreditNoteDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('credit_note_details', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('invoice_id')->unsigned();
            $table->integer('credit_note_id')->unsigned();
            $table->integer('sale_order_id')->unsigned()->nullable();
            $table->integer('sale_return_id')->unsigned()->nullable();
            $table->integer('return_receive_id')->unsigned()->nullable();
            $table->integer('organization_id')->unsigned();
            $table->integer('item_id')->unsigned();
            $table->integer('warehouse_id')->unsigned()->nullable();
            $table->string('status')->default("draft")->nullable();
            $table->dateTime('credit_note_date');
            $table->integer('credits');
            $table->integer('adjustment')->default(0);
            $table->string('adjustement_criteria')->default("amount");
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
        Schema::drop('credit_note_details');
    }
}
