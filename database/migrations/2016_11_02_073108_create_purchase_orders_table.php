<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePurchaseOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->increments('id');
            $table->string('purchase_order_no');
            $table->enum('status', ['cancelled', 'closed', 'draft', 'issued'])->default('draft');
            $table->enum('receive_status', ['partially received', 'received'])->nullable();
            $table->enum('bill_status', ['partially billed', 'billed'])->nullable();
            $table->enum('type', ['backorder', 'dropship'])->nullable();
            $table->enum('discount_type', ['amount', 'percent'])->nullable();
            $table->double('discount_transaction_level')->default(0);
            $table->double('adjustment')->default(0);
            $table->double('total');
            $table->dateTime('order_date');
            $table->dateTime('expected_delivery_date');
            $table->string('reference')->nullable();
            $table->boolean('is_item_cancelled')->nullable();
            $table->boolean('is_active');
            $table->integer('billing_address_id')->unsigned()->nullable();
            $table->json('billing_address')->nullable();
            $table->integer('vendor_id')->unsigned();
            $table->foreign('vendor_id')->references('id')->on('contacts');
            $table->integer('currency_id')->unsigned();
            $table->foreign('currency_id')->references('id')->on('currencies');
            $table->integer('warehouse_id')->unsigned()->nullable();
            $table->foreign('warehouse_id')->references('id')->on('warehouses');
            $table->integer('created_by')->unsigned();
            $table->foreign('created_by')->references('id')->on('users');
            $table->integer('organization_id')->unsigned();
            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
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
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('purchase_orders');
        Schema::enableForeignKeyConstraints();
    }
}
