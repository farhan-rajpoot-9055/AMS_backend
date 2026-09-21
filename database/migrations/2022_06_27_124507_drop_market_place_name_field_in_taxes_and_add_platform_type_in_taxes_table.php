<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class DropMarketPlaceNameFieldInTaxesAndAddPlatformTypeInTaxesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumns('taxes', ['platform_type'])) {
            Schema::table('taxes', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('authority');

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

        if (Schema::hasColumn('taxes', 'platform_type')) {
            Schema::table('taxes', function (Blueprint $table) {
                $table->dropColumn('platform_type');

            });
        }
    }
}
