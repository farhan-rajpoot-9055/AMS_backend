<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateOrganizationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('logo')->nullable();
            $table->string('company_street')->nullable();
            $table->string('company_province')->nullable();
            $table->string('company_postal_code')->nullable();
            $table->string('company_city')->nullable();
            $table->string('company_website')->nullable();
            $table->string('primary_contact_name')->nullable();
            $table->string('primary_contact_email')->nullable();
            $table->dateTime('inventory_start_date')->nullable();
            $table->string('time_zone')->nullable();
            $table->string('phone')->nullable();
            $table->enum('date_separator', ['-', '.', '/'])->nullable();
            $table->enum('date_format', [
                'short1', 'short2', 'short3',
                'medium1', 'medium2', 'medium3',
                'long1', 'long2', 'long3', 'long4', 'long5'
            ])->nullable();
            $table->boolean('is_active')->unsigned();
            $table->integer('country_id')->unsigned()->nullable();
            $table->foreign('country_id')->references('id')->on('countries');
            $table->integer('fiscal_year_id')->unsigned()->nullable();
            $table->foreign('fiscal_year_id')->references('id')->on('fiscal_years');
            $table->integer('base_currency_id')->unsigned()->nullable();
            $table->integer('primary_warehouse_id')->unsigned()->nullable();
            $table->integer('organization_type_id')->unsigned()->nullable();
            $table->foreign('organization_type_id')->references('id')->on('organization_types');
            $table->integer('owner_id')->unsigned();
            $table->foreign('owner_id')->references('id')->on('users');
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
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('organizations');
        Schema::enableForeignKeyConstraints();
    }
}
