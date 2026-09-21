<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateExpenseDepartmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('expense_departments')) {
            Schema::create('expense_departments', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');

                $table->boolean('is_active')->default(1);
                $table->integer('sortorder')->default(0);

                $table->integer('head_id')->unsigned()->nullable();
                $table->foreign('head_id')
                    ->references('id')
                    ->on('users');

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
        Schema::dropIfExists('expense_departments');
        Schema::enableForeignKeyConstraints();
    }
}
