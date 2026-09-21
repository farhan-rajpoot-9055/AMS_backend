<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateOrganizationPaymentHistoryTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('organization_payment_history', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('organization_id')->references('id')->on('organizations');
            $table->integer('package_plan_id')->nullable();
            $table->integer('organization_package_plan_history_id')->nullable();
            $table->integer('user_id')->references('id')->on('users');
            $table->float('price');
            $table->longText('response_status')->nullable();
            $table->longText('payment_status')->nullable();
            $table->string('agreement_token')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->tinyInteger('enabled')->default(1);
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
        Schema::dropIfExists('organization_payment_history');
    }
}
