<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAccountSubTypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('account_sub_types', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('account_type_id')->unsigned();
            $table->foreign('account_type_id')->references('id')->on('account_types')->onDelete('cascade');
            $table->string('name');
            $table->string('description')->nullable();
            $table->boolean('reserved')->default(false);
            $table->integer('basic_account_sub_type_id')->unsigned()->nullable();
            $table->foreign('basic_account_sub_type_id')->references('id')->on('basic_account_sub_types')->onDelete('cascade');
            //['depreciable assets', 'accumulated depreciation', 'accumulated amortization', 'accumulated depletion']
            $table->boolean('is_active')->default(1);
            $table->boolean('is_deleteable')->default(false);
            $table->integer('created_by')->nullable();
            $table->integer('organization_id')->nullable();
            $table->string('platform_type')->default(config('app.platform_type'))->nullable();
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
        Schema::dropIfExists('account_sub_types');
    }
}
