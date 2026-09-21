<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('items')) {
            Schema::create('items', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');
                $table->string('sku')->nullable();
                $table->string('unit')->nullable();
                $table->string('upc')->nullable();
                $table->string('mpn')->nullable();
                $table->string('ean')->nullable();
                $table->string('isbn')->nullable();
                $table->enum('type', ['goods', 'service']);
                $table->double('opening_stock_value')->nullable();
                $table->double('purchase_unit_price');
                $table->text('purchase_description')->nullable();
                $table->double('sales_unit_price');
                $table->text('sales_description')->nullable();
                $table->string('manufacturer')->nullable();
                $table->json('images')->nullable();
                $table->double('reorder_level')->nullable();
                $table->boolean('is_active');
                $table->enum('inventory_type', ['inventory', 'noninventory']);
                $table->integer('purchase_account_id')->unsigned();
                $table->foreign('purchase_account_id')->references('id')->on('accounts');
                $table->integer('sales_account_id')->unsigned();
                $table->foreign('sales_account_id')->references('id')->on('accounts');
                $table->integer('tax_id')->unsigned()->nullable();
                $table->foreign('tax_id')->references('id')->on('taxes');
                $table->integer('vendor_id')->unsigned()->nullable();
                $table->foreign('vendor_id')->references('id')->on('contacts');
                $table->integer('created_by')->unsigned();
                $table->foreign('created_by')->references('id')->on('users');
                $table->integer('organization_id')->unsigned();
                $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }
    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('items');
    }
}
