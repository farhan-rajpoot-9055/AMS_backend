<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateInvoiceItemDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        //
        Schema::create('invoice_item_details', function (Blueprint $table){

            $table->increments('id')->unsigned();
            $table->integer('invoice_id')->unsigned();
            $table->foreign('invoice_id')
                  ->references('id')
                  ->on('invoices');
            $table->integer('item_id')->unsigned();
            $table->foreign('item_id')
                  ->references('id')
                  ->on('items');
            $table->string('item_name');
            $table->double('quantity');
            $table->double('discount_item_level')->nullable();
            $table->enum('discount_type', ['amount', 'percent'])->nullable();
            $table->double('rate')->nullable();
            $table->integer('tax_id')->unsigned()->nullable();
            $table->foreign('tax_id')
                  ->references('id')
                  ->on('taxes');
            $table->string('tax_name')->nullable();
            $table->double('tax_rate')->nullable();
            $table->double('tax_amount')->nullable();
            $table->double('amount')->nullable();
            
            $table->integer('created_by')->unsigned();
            $table->foreign('created_by')
                  ->references('id')
                  ->on('users');

            $table->integer('organization_id')->unsigned();
            $table->foreign('organization_id')
                  ->references('id')
                  ->on('organizations')
                  ->onDelete('cascade');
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
        //
        Schema::dropIfExists('invoice_item_details');
    }
}
