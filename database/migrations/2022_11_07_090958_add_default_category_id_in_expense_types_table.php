<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDefaultCategoryIdInExpenseTypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (!Schema::hasColumns('expense_types', ['description', 'default_category_id'])) {
            Schema::table('expense_types', function (Blueprint $table) {
                $table->longText('description')->nullable()->after('name');
                $table->integer('default_category_id')->unsigned()->nullable()->after('description');;
                $table->foreign('default_category_id')->references('id')->on('expense_categories');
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
        if (Schema::hasColumns('expense_types', ['description', 'default_category_id'])) {
            Schema::table('expense_types', function (Blueprint $table) {
                $table->dropColumn('description');
                $table->dropConstrainedForeignId('default_category_id');
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
