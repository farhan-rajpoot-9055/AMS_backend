<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePackagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('packages', function (Blueprint $table) {

            $table->increments('id')->unsigned();
            $table->string('package_no');
            $table->integer('sales_order_id')->unsigned();
            $table->foreign('sales_order_id')
                  ->references('id')
                  ->on('sales_orders');
            $table->dateTime('package_date');
            $table->enum('status', ['delivered', 'not shipped', 'shipped']);
            $table->double('total_quantity');
            $table->boolean('is_active')->default(1);
            $table->integer('customer_id')->unsigned(); // Contact type need to be customer
            $table->foreign('customer_id')
                ->references('id')
                ->on('contacts');
            $table->integer('warehouse_id')->unsigned();
            $table->foreign('warehouse_id')
                ->references('id')
                ->on('warehouses');
            $table->integer('created_by')->unsigned();
            $table->foreign('created_by')->references('id')->on('users');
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
        Schema::dropIfExists('packages');
    }
}
