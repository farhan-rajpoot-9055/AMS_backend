<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTagsDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('tags_details')) {
            Schema::create('tags_details', function (Blueprint $table) {
                $table->increments('id');

                $table->integer('tag_id')->unsigned()->nullable();
                $table->foreign('tag_id')->references('id')->on('tags');
                $table->string('name');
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
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('tags_details');
        Schema::enableForeignKeyConstraints();
    }
}
