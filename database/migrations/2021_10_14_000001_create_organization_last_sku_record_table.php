<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateOrganizationLastSkuRecordTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('last_sku_records', function (Blueprint $table) {
            $table->increments('id');
            $table->string('auto_serial');
            $table->string('last_serial');
            $table->integer('organization_id')->unsigned();
            $table->foreign('organization_id')->references('id')
                  ->on('organizations')
                  ->onDelete('cascade');
            $table->integer('entered_by')->unsigned()->nullable();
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
        Schema::dropIfExists('last_sku_records');
    }
}
