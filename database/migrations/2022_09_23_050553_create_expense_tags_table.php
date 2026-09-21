<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateExpenseTagsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('expense_tags')) {
            Schema::create('expense_tags', function (Blueprint $table) {
                $table->id();

                $table->integer('expense_id')->unsigned()->nullable();
                $table->foreign('expense_id')->references('id')->on('expenses');

                $table->integer('expense_details_id')->unsigned()->nullable();
                $table->foreign('expense_details_id')->references('id')->on('expense_details');

                $table->integer('tag_id')->unsigned()->nullable();
                $table->foreign('tag_id')->references('id')->on('tags');

                $table->string('tag_name')->nullable();

                $table->integer('tag_details_id')->unsigned()->nullable();
                $table->foreign('tag_details_id')->references('id')->on('tags_details');

                $table->string('tag_details_name')->nullable();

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
        Schema::dropIfExists('expense_tags');
        Schema::enableForeignKeyConstraints();
    }
}
