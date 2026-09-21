<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateShipmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        //
        Schema::create('shipments', function (Blueprint $table) {
            $table->increments('id');
            $table->string('shipment_no');
            $table->integer('package_id')->unsigned();
            $table->foreign('package_id')
                  ->references('id')
                  ->on('packages')
                  ->onDelete('cascade');

            $table->dateTime('shipment_date');
            $table->enum('status', ['delivered', 'not shipped', 'shipped'])->nullable();
            $table->string('carrier');
            $table->string('tracking_no')->nullable();
            $table->double('shipping_charge')->nullable();
            $table->longText('note')->nullable();
            $table->boolean('is_active');

            $table->integer('sales_order_id')->unsigned();
            $table->foreign('sales_order_id')
                  ->references('id')
                  ->on('sales_orders');

            $table->integer('created_by')->unsigned();
            $table->foreign('created_by')->references('id')->on('users')
                  ->onDelete('cascade');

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
        //
        Schema::dropIfExists('shipments');
    }
}
