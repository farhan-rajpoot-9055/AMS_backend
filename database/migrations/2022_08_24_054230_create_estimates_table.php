<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEstimatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('estimates', function (Blueprint $table) {
            $table->increments('id')->unsigned();
            $table->string('estimate_no');//has to be unique for different organization
            $table->enum('status', [ 'canceled', 'closed', 'confirmed', 'draft', 'onhold' , 'void'])->default('Draft');
            $table->dateTime('order_date');
            $table->dateTime('expected_shipment_date')->nullable();
            $table->string('reference');
            $table->enum('discount_level', ['transaction', 'item'])->nullable();
            $table->double('discount_transaction_level')->nullable();
            $table->enum('discount_type', ['percent', 'amount'])->nullable();
            $table->double('shipping_charge')->nullable();
            $table->double('shipping_tax')->default(0);
            $table->double('adjustment')->nullable();
            $table->double('total');
            $table->longText('customer_note')->nullable();
            $table->longText('terms_and_condition')->nullable();
            $table->enum('backorder_status', ['backordered', 'partially backordered'])->nullable();
            $table->enum('dropship_status', ['dropshipped', 'partially dropshipped'])->nullable();
            $table->boolean('clone_status')->default(0);
            $table->enum('invoice_status', ['invoiced', 'partially invoiced'])->nullable();
            $table->enum('package_status', ['packed', 'partially packed'])->nullable();
            $table->string('display_name')->nullable();
            $table->enum('shipment_status', ['delivered', 'partially delivered'])->nullable();

            $table->json('billing_address')->nullable();
            $table->json('shipping_address')->nullable();

            $table->integer('warehouse_id')->unsigned();
            $table->foreign('warehouse_id')
                ->references('id')
                ->on('warehouses');

            $table->integer('customer_id')->unsigned();// Contact type need to be customer
            $table->foreign('customer_id')
                ->references('id')
                ->on('contacts');

            $table->integer('billing_address_id')->unsigned()->nullable();
            $table->integer('shipping_address_id')->unsigned()->nullable();

            $table->integer('delivery_method_id')->unsigned()->nullable();
            $table->foreign('delivery_method_id')
                ->references('id')
                ->on('delivery_methods');

            $table->integer('sales_person_id')->unsigned()->nullable();// users as sales person
            $table->foreign('sales_person_id')
                ->references('id')
                ->on('users');

            $table->integer('currency_id')->unsigned();
            $table->foreign('currency_id')->references('id')->on('currencies');

            $table->integer('created_by')->unsigned();
            $table->foreign('created_by')
                ->references('id')
                ->on('users');

            $table->integer('organization_id')->unsigned();
            $table->foreign('organization_id')
                ->references('id')
                ->on('organizations')
                ->onDelete('cascade');

            $table->integer('sales_orders_id')->unsigned()->nullable();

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
        Schema::dropIfExists('estimates');
    }
}
