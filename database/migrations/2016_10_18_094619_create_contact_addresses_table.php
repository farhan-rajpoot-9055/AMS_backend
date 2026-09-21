<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateContactAddressesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('contact_addresses')) {
            Schema::create('contact_addresses', function (Blueprint $table) {
                $table->increments('id')->unsigned();
                $table->enum('address_type', ['additional', 'billing', 'shipping'])->nullable();
                $table->string('attention')->nullable();
                $table->string('street')->nullable();
                $table->integer('country_id')->nullable()->unsigned();
                $table->foreign('country_id')->references('id')->on('countries');
                $table->string('city')->nullable();
                $table->string('state')->nullable();
                $table->string('zip_code')->nullable();
                $table->string('fax')->nullable();
                $table->string('phone')->nullable();
                $table->boolean('is_active')->default(1);

                $table->integer('contact_id')->unsigned();
                $table->foreign('contact_id')->references('id')->on('contacts');

                $table->integer('created_by')->unsigned();
                $table->foreign('created_by')->references('id')->on('users');

                $table->integer('organization_id')->unsigned();
                $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');

                $table->timestamps();
                $table->softDeletes();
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
        Schema::dropIfExists('contact_addresses');
    }
}
