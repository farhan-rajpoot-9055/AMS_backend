<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateGlobalCurrenciesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::dropIfExists('global_currencies');
        Schema::create('global_currencies', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('currency_code');
            $table->string('symbol');
            $table->double('exchange_rate');
            $table->integer('sortorder')->default(0);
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
        Schema::dropIfExists('global_currencies');
    }
}
