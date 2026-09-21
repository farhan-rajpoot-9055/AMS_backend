<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterExpeseDetailsIdInExpenseTagsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (Schema::hasColumn('expense_tags', 'expense_details_id')) {
            Schema::table('expense_tags', function (Blueprint $table) {
                $table->dropForeign(['expense_details_id']);
            });
        }
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::disableForeignKeyConstraints();
        if (Schema::hasColumn('expense_tags', 'expense_details_id')) {
            Schema::table('expense_tags', function (Blueprint $table) {
                $table->foreign(['expense_details_id'])->references('id')->on('expense_details');
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
