<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateExpenseCategoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('expense_categories')) {
            Schema::create('expense_categories', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');
                $table->string('icon')->nullable();
                $table->string('expensetype')->nullable();

                $table->integer('expense_type_id')->unsigned()->nullable();
                $table->foreign('expense_type_id')->references('id')->on('expense_types');

                $table->boolean('is_active')->default(1);
                $table->integer('sortorder')->default(0);
                $table->integer('created_by')->unsigned()->nullable();
                $table->foreign('created_by')
                    ->references('id')
                    ->on('users');

                $table->integer('organization_id')->unsigned()->nullable();
                $table->foreign('organization_id')
                    ->references('id')
                    ->on('organizations')
                    ->onDelete('cascade');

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
        Schema::dropIfExists('expense_categories');
        Schema::enableForeignKeyConstraints();
    }
}
