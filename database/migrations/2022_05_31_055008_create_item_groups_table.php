<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateItemGroupsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('item_groups')) {
        Schema::create('item_groups', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('brand')->nullable();
            $table->string('unit')->nullable();
            $table->string('manufacturer')->nullable();
            $table->json('images')->nullable();
            $table->enum('type', ['goods', 'service']);
            $table->enum('inventory_type', ['inventory', 'noninventory']);
            $table->integer('purchase_account_id')->unsigned();
            $table->foreign('purchase_account_id')->references('id')->on('accounts');
            $table->integer('sales_account_id')->unsigned();
            $table->foreign('sales_account_id')->references('id')->on('accounts');
            $table->integer('tax_id')->unsigned()->nullable();
            $table->foreign('tax_id')->references('id')->on('taxes');
            $table->longText('description')->nullable();
            $table->integer('created_by')->unsigned();
            $table->foreign('created_by')->references('id')->on('users');
            $table->integer('organization_id')->unsigned();
            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
            $table->boolean('is_active')->default(1);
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
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('item_groups');
        Schema::enableForeignKeyConstraints();
    }
}
