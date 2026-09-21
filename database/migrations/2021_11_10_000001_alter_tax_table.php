<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterTaxTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        Schema::table('taxes', function (Blueprint $table) {
            $table->string('market_place')->nullable()->after('authority');
//            $table->bigInteger('store_id')->unsigned()->nullable()->after('market_place');
//            $table->foreign('store_id')->references('id')->on('stores');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('taxes', 'market_place')) {
            Schema::table('taxes', function (Blueprint $table) {
                $table->dropColumn('market_place');
//            $table->dropColumn('store_id');
            });
        }
    }
}
