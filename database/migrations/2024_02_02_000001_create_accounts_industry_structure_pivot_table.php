<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAccountsIndustryStructurePivotTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('accounts_industry_business_pivot', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('organization_type_id')->unsigned();
            $table->integer('business_type_id')->unsigned();
            $table->integer('account_id')->unsigned();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('accounts_industry_business_pivot');
    }
}
