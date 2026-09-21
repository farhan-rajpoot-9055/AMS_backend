<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterEstimateAcceptDateDataTypeInEstimatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasColumn('estimates', 'estimate_accept_date')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->dateTime('estimate_accept_date')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('estimates','estimate_accept_date')){
            Schema::table('estimates', function (Blueprint $table) {
                $table->integer('estimate_accept_date')->change();
            });
        }
    }
}
