<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCurrencyExchangeRateHistoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('currency_exchange_rate_histories', function (Blueprint $table) {
            $table->increments('id');
            $table->string('base_currency_code', 10)->index();
            $table->tinyInteger('status')->default(0);
            $table->dateTime('date')->nullable();
            $table->string('url')->nullable();
            $table->json('response')->nullable();
            $table->string('added_by')->nullable();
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
        Schema::dropIfExists('currency_exchange_rate_histories');
    }
}
