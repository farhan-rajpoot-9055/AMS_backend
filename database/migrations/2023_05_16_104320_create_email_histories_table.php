<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEmailHistoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('email_histories', function (Blueprint $table) {
            $table->increments('id');
            $table->string('module_name')->nullable();
            $table->integer('subject_id')->nullable();
            $table->string('description')->nullable();
            $table->integer('modified_version')->default(0);
            $table->string('send_to')->nullable();
            $table->string('mail_body')->nullable();
            $table->integer('user_id')->nullable();
            $table->integer('organization_id')->nullable();
            $table->dateTime('created_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('email_histories');
    }
}
