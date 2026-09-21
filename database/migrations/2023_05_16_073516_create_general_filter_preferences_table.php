<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateGeneralFilterPreferencesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('general_filter_preferences')) {
            Schema::create('general_filter_preferences', function (Blueprint $table) {
                $table->increments('id');
                $table->string('module_name');
                $table->string('slug');
                $table->boolean('status')->default(1);
                $table->json('preferences');
                $table->integer('created_by')->unsigned()->nullable();
                $table->foreign('created_by')->references('id')->on('users');
                $table->string('platform_type')->nullable()->default(config('app.jsonIms'));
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
        Schema::dropIfExists('general_filter_preferences');
    }
}
