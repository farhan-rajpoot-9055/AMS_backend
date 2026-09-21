<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLatestExchangeRateFieldInCurrenciesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('currencies', 'latest_exchange_rate')) {
            Schema::table('currencies', function (Blueprint $table) {
                $table->double('latest_exchange_rate')->after('exchange_rate')->default(0);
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
        if (Schema::hasColumn('currencies', 'latest_exchange_rate')) {
            Schema::table('currencies', function (Blueprint $table) {
                $table->dropColumn('latest_exchange_rate');
            });
        }
    }
}
