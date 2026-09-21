<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateOrganizationPackagePlanTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('organization_package_plan', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('organization_id')->references('id')->on('organizations');
            $table->integer('package_plan_id')->references('id')->on('package_plans');
            $table->integer('user_id')->references('id')->on('users');
            $table->string('name');
            $table->string('slug');
            $table->float('price');
            $table->string('currency')->nullable();
            $table->timestamp('start_time')->nullable();
            $table->timestamp('expire_time')->nullable();
            $table->timestamp('month_start')->nullable();
            $table->timestamp('month_end')->nullable();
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
            $table->tinyInteger('is_trial')->default(0);
            $table->tinyInteger('is_trial_availed')->default(0);
            $table->tinyInteger('purchase_in_trial')->default(0);
            $table->tinyInteger('is_down_grade_plan')->default(0);
            $table->tinyInteger('is_up_grade_plan')->default(0);
            $table->tinyInteger('set_by_admin')->default(0);
            $table->tinyInteger('package_plan_page_visibility')->default(0);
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
        Schema::dropIfExists('organization_package_plan');
    }
}
