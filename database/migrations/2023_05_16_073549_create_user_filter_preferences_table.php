<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUserFilterPreferencesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('user_filter_preferences')) {
            Schema::create('user_filter_preferences', function (Blueprint $table) {
                $table->increments('id');
                $table->string('module_name');
                $table->string('slug');
                $table->boolean('status')->default(1);
                $table->json('preferences');
                $table->integer('organization_id')->unsigned();
                $table->foreign('organization_id')
                    ->references('id')
                    ->on('organizations')
                    ->onDelete('cascade');
                $table->integer('organization_owner_id')->unsigned();
                $table->foreign('organization_owner_id')->references('id')->on('users');
                $table->string('platform_type')->nullable()->default(config('app.jsonIms'));
                $table->integer('created_by')->unsigned();
                $table->foreign('created_by')->references('id')->on('users');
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
        Schema::dropIfExists('user_filter_preferences');
    }
}
