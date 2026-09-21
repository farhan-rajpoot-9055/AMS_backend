<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRefundsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('advance_payment_id')->unsigned();
            $table->integer('customer_id')->unsigned();
            $table->dateTime('refund_date');
            $table->double('amount');
            $table->string('mode')->nullable();
            $table->string('reference')->nullable();
            $table->text('note')->nullable();
            $table->string('type',50); //invoice or bill
            $table->integer('currency_id')->unsigned();
            $table->integer('created_by')->unsigned();
            $table->integer('organization_id')->unsigned();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('advance_payment_id')->references('id')->on('advance_payments');
            $table->foreign('customer_id')->references('id')->on('contacts');
            $table->foreign('currency_id')->references('id')->on('currencies');
            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('refunds');
    }
}
