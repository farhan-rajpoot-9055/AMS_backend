<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateReleaseUpdatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('release_updates', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('version_release_id')->unsigned();
            $table->foreign('version_release_id')->references('id')->on('version_releases');
            $table->string('title');
            $table->longText('description');
            $table->string('link')->nullable();
            $table->string('link_text')->nullable();
            $table->boolean('enabled')->default(0);
            $table->integer('created_by')->unsigned();
            $table->foreign('created_by')->references('id')->on('admin_users');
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
        Schema::dropIfExists('release_updates');
    }
}
