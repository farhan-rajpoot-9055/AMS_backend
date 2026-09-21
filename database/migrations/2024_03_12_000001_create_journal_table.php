<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateJournalTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('journal', function (Blueprint $table) {
            $table->increments('id');
            $table->string('module_type');
            $table->integer('subject_id')->unsigned();
            $table->string('notes', 1000)->nullable();
            $table->string('reference')->nullable();
            $table->string('journal_no')->nullable();
            $table->boolean('is_active')->default(1);
            $table->string('journal_type')->nullable();
            $table->boolean('cash_type')->default(1);
            $table->integer('organization_id')->unsigned();
            $table->foreign('organization_id')->references('id')->on('organizations');
            $table->integer('created_by')->unsigned();
            $table->foreign('created_by')->references('id')->on('users');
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
        Schema::dropIfExists('journal');
        Schema::enableForeignKeyConstraints();
    }
}
