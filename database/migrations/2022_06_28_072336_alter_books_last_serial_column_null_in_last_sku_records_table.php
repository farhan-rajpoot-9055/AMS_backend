<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterBooksLastSerialColumnNullInLastSkuRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('last_sku_records', function (Blueprint $table) {
            $table->string('last_serial')->unsigned()->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('last_sku_records', function (Blueprint $table) {
            $table->string('last_serial')->unsigned()->nullable(false)->change();
        });
    }
}
