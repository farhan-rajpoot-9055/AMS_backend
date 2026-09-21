<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTripCarRentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('trip_car_rents', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('trip_id')->unsigned();
            $table->foreign('trip_id')->references('id')->on('trips');

            $table->string('pickup_place_name');
            $table->string('pickup_city')->nullable();
            $table->string('pickup_country')->nullable();
            $table->date('pickup_date');
            $table->string('pickup_time');

            $table->string('dropoff_place_name');
            $table->string('dropoff_city')->nullable();
            $table->string('dropoff_country')->nullable();
            $table->date('dropoff_date');
            $table->string('dropoff_time');

            $table->integer('car_type_id')->unsigned();
            $table->foreign('car_type_id')->references('id')->on('car_types');

            $table->boolean('with_driver')->default(0);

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
        Schema::dropIfExists('trip_car_rents');
    }
}
