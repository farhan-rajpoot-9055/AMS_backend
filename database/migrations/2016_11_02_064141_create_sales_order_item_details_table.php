<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateSalesOrderItemDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        //
        Schema::create('sales_order_item_details', function (Blueprint $table){

            $table->increments('id')->unsigned();
            $table->integer('sales_order_id')->unsigned();
            $table->foreign('sales_order_id')
                  ->references('id')
                  ->on('sales_orders');
            $table->integer('item_id')->unsigned();
            $table->foreign('item_id')
                  ->references('id')
                  ->on('items');
            $table->string('item_name');
            $table->double('quantity');
            $table->double('invoiced')->default(0.00);
            $table->double('packed')->default(0.00);
            $table->double('shipped')->default(0.00);
            $table->double('delivered')->default(0.00);
            $table->double('dropshipped')->default(0.00);
            $table->double('backordered')->default(0.00);
            $table->double('discount_item_level')->nullable();
            $table->enum('discount_type', ['percent', 'amount'])->nullable();
            $table->double('rate');
            $table->integer('tax_id')->unsigned()->nullable();
            $table->foreign('tax_id')
            ->references('id')
            ->on('taxes');
            $table->string('tax_name')->nullable();
            $table->double('tax_rate')->nullable();
            $table->double('tax_amount')->nullable();
            $table->double('amount');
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
        Schema::dropIfExists('sales_order_item_details');
    }
}
