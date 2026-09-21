<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateContactsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('contacts')) {
            Schema::create('contacts', function (Blueprint $table) {
                $table->increments('id')->unsigned();
                $table->string('salutation');
                $table->string('first_name');
                $table->string('last_name');
                $table->string('display_name');
                $table->string('company_name');
                $table->string('email')->nullable();
                $table->string('work_phone')->nullable();
                $table->string('mobile')->nullable();
                $table->string('skype')->nullable();
                $table->string('facebook')->nullable();
                $table->string('twitter')->nullable();
                $table->string('note')->nullable();
                $table->string('designation')->nullable();
                $table->string('department')->nullable();
                $table->string('website')->nullable();
                $table->boolean('tax_payable')->nullable();
                $table->integer('payment_terms')->nullable();
                $table->boolean('is_active');
                $table->integer('currency_id')->unsigned();
                $table->foreign('currency_id')->references('id')->on('currencies');
                $table->integer('contact_type_id')->unsigned();
                $table->foreign('contact_type_id')->references('id')->on('contact_types');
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
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('contacts');
        Schema::enableForeignKeyConstraints();
    }
}
