<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateActivityLogsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->increments('id');
                $table->string('title')->nullable();
                $table->string('description');
                $table->enum('type', ['created', 'updated', 'deleted'])->nullable();
                $table->string('link')->nullable();
                $table->string('model_name')->nullable();
                $table->integer('model_key')->nullable();
                $table->string('subject')->nullable();
                $table->integer('subject_id')->nullable();
                $table->string('creator')->nullable();
                $table->integer('creator_id')->nullable();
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
        if(config('app.ims_books_shared_db') == true) {
            Schema::dropIfExists('activity_logs');
        }else{
            Schema::dropIfExists('activity_logs');
        }
    }
}
