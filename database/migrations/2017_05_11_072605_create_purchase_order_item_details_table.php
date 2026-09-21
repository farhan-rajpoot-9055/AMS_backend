<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePurchaseOrderItemDetailsTable extends Migration
{
    public function up()
    {
        Schema::create('purchase_order_item_details', function (Blueprint $table) {
            $table->increments('id')->unsigned();
            $table->integer('purchase_order_id')->unsigned();
            $table->foreign('purchase_order_id')->references('id')->on('purchase_orders');
            $table->integer('item_id')->unsigned();
            $table->foreign('item_id')->references('id')->on('items');
            $table->string('item_name');
            $table->double('rate')->unsigned();
            $table->double('quantity')->unsigned();
            $table->double('billed_quantity')->unsigned()->default(0);
            $table->double('received_quantity')->unsigned()->default(0);
            $table->double('cancelled_quantity')->unsigned()->default(0);
            $table->double('amount')->unsigned();
            $table->integer('tax_id')->unsigned()->nullable();
            $table->foreign('tax_id')->references('id')->on('taxes');
            $table->string('tax_name')->nullable();
            $table->double('tax_rate')->unsigned()->nullable();
            $table->double('tax_amount')->nullable()->nullable();
            $table->integer('account_id')->unsigned();
            $table->foreign('account_id')->references('id')->on('accounts');
            $table->integer('created_by')->unsigned();
            $table->foreign('created_by')->references('id')->on('users');
            $table->integer('organization_id')->unsigned();
            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
            $table->timestamps();
            $table->softDeletes();
        });

    }

    public function down()
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('purchase_order_item_details');
        Schema::enableForeignKeyConstraints();
    }

}
