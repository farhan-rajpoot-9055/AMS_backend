<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateExpenseTypeCategoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('expense_type_categories')) {
            Schema::create('expense_type_categories', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('expense_type_id')->unsigned();
                $table->foreign('expense_type_id')->references('id')->on('expense_types');
                $table->integer('expense_category_id')->unsigned();
                $table->foreign('expense_category_id')->references('id')->on('expense_categories');
                $table->integer('default_category_id')->unsigned();
                $table->foreign('default_category_id')->references('id')->on('expense_categories');
                $table->boolean('is_active')->default(1);
                $table->integer('sortorder')->default(0);

                $table->integer('created_by')->unsigned();
                $table->foreign('created_by')->references('id')->on('users');
                $table->integer('organization_id')->unsigned();
                $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
                $table->string('platform_type')->nullable();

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
        Schema::dropIfExists('expense_type_categories');
        Schema::enableForeignKeyConstraints();
    }
}
