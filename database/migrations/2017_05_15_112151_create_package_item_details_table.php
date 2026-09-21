<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePackageItemDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        //
        Schema::create('package_item_details', function (Blueprint $table){

            $table->increments('id')->unsigned();
            $table->integer('package_id')->unsigned();
            $table->foreign('package_id')
                  ->references('id')
                  ->on('packages');

            $table->integer('item_id')->unsigned();
            $table->foreign('item_id')
                  ->references('id')
                  ->on('items');
            $table->string('item_name');
            $table->double('quantity')->default(0.00);
            $table->integer('stock_id')->unsigned();
            $table->foreign('stock_id')
                  ->references('id')
                  ->on('stocks');
            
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
     * @return void
     */
    public function down()
    {
        //
        Schema::dropIfExists('package_item_details');
    }
}
