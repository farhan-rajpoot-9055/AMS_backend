<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateRawItemAssociationTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('raw_item_associations')) {
            Schema::create('raw_item_associations', function (Blueprint $table) {
                $table->increments('id');

                $table->integer('item_id')->unsigned();
                $table->foreign('item_id')->references('id')->on('items')->onDelete('cascade');

                $table->integer('raw_item_id')->unsigned();
                $table->foreign('raw_item_id')->references('id')->on('raw_items')->onDelete('cascade');

                $table->double('quantity')->default(0);

                $table->integer('created_by')->unsigned();
                $table->foreign('created_by')->references('id')->on('users');

                $table->integer('organization_id')->unsigned();
                $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');

                $table->integer('warehouse_id')->unsigned();
                $table->foreign('warehouse_id')->references('id')->on('warehouses');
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
        if (Schema::hasTable('raw_item_associations')) {
            Schema::dropIfExists('raw_item_associations');
        }
    }
}
