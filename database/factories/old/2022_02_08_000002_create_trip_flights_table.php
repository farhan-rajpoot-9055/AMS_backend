<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTripFlightsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('trip_flights', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('trip_id')->unsigned();
            $table->foreign('trip_id')->references('id')->on('trips');

            $table->string('depart_acode')->nullable();
            $table->string('depart_aname')->nullable();
            $table->string('depart_city')->nullable();
            $table->string('depart_country')->nullable();

            $table->integer('round_order')->default(0);

            $table->date('depart_date');
            $table->string('depart_time');

            $table->integer('seat_pref_id')->unsigned();
            $table->foreign('seat_pref_id')->references('id')->on('seat_preferences');

            $table->integer('meal_pref_id')->unsigned();
            $table->foreign('meal_pref_id')->references('id')->on('meal_preferences');

            $table->integer('flight_pref_id')->unsigned();
            $table->foreign('flight_pref_id')->references('id')->on('flight_preferences');

            $table->longText('description')->nullable();

            $table->boolean('is_active')->default(1);
            $table->integer('sortorder')->default(0);

            $table->integer('created_by')->unsigned()->nullable();
            $table->foreign('created_by')->references('id')->on('users');

            $table->integer('organization_id')->unsigned()->nullable();
            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');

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
        Schema::dropIfExists('trip_flights');
    }
}
