<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateImsBmsAccountsPivotTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ims_bms_accounts_pivot', function (Blueprint $table) {
            $table->id();
            $table->integer('ims_account_id')->nullable()->unsigned();
            $table->foreign('ims_account_id')->references('id')->on('accounts');
            $table->string('ims_account_title')->nullable();
            $table->integer('bms_account_id')->nullable()->unsigned();
            $table->foreign('bms_account_id')->references('id')->on('accounts');
            $table->string('bms_account_title')->nullable();
            $table->integer('organization_id')->unsigned();
            $table->foreign('organization_id')->references('id')->on('organizations');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('ims_bms_accounts_pivot');
    }
}
