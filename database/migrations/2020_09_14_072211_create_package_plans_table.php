<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePackagePlansTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('package_plans', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('slug');
            $table->float('price');
            $table->string('duration');
            $table->longText('description')->nullable();
            $table->integer('warehouses_limit')->nullable();
            $table->integer('organization_users_limit')->nullable();
            $table->integer('orders_limit')->nullable();
            $table->integer('purchase_orders_limit')->nullable();
            $table->integer('invoices_limit')->nullable();
            $table->integer('bills_limit')->nullable();
            $table->integer('sales_orders_limit')->nullable();
            $table->integer('contacts_limit')->nullable();
            $table->integer('items_limit')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->tinyInteger('enabled')->default(1);
            $table->integer('priority')->nullable();
            $table->integer('sort_order')->nullable();
            $table->tinyInteger('trial_package')->default(0);
            $table->integer('admin_user_id')->references('id')->on('admin_users');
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
        Schema::dropIfExists('package_plans');
    }
}
