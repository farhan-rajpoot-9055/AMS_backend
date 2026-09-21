<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEstimateItemDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('estimate_item_details', function (Blueprint $table) {
            $table->increments('id')->unsigned();
            $table->integer('estimate_id')->unsigned();
            $table->foreign('estimate_id')
                  ->references('id')
                  ->on('estimates');
                  $table->integer('item_id')->unsigned();
                  $table->foreign('item_id')
                  ->references('id')
                  ->on('items');
                  $table->string('item_name');
                  $table->integer('warehouse_id')->unsigned()->nullable();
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
            $table->boolean('direct_sale')->default(0);
            $table->string('extra_description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->integer('created_by')->unsigned();
            $table->foreign('created_by')
            ->references('id')
            ->on('users');
            $table->integer('sales_orders_id')->unsigned()->nullable();
            $table->integer('sales_order_item_details_id')->unsigned()->nullable();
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
        Schema::dropIfExists('estimate_item_details');
    }
}
