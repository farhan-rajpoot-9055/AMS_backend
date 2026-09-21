<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateRawItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('raw_items')) {
            Schema::create('raw_items', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');
                $table->text('description')->nullable();
                $table->json('images')->nullable();
                $table->string('unit')->nullable();
                $table->boolean('is_active')->default(true);
                $table->double('opening_stock')->default(0);
                $table->double('physical_stock')->default(0);
                $table->double('accounting_stock')->default(0);
                $table->double('re_order_level')->default(0);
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
        if (Schema::hasTable('raw_items')) {
            Schema::dropIfExists('raw_items');
        }
    }
}
