<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateItemAdjustmentsTable extends Migration
{

    public function up()
    {
        Schema::create('item_adjustments', function (Blueprint $table) {
            $table->increments('id');
            $table->datetime('adjustment_date');
            $table->enum('type', ['quantity']);
            $table->string('reason');
            $table->text('description');
            $table->boolean('is_active');
            $table->integer('account_id')->unsigned();
            $table->foreign('account_id')->references('id')->on('accounts');
            $table->integer('warehouse_id')->unsigned();
            $table->foreign('warehouse_id')->references('id')->on('warehouses');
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
        Schema::dropIfExists('item_adjustments');
    }
}
