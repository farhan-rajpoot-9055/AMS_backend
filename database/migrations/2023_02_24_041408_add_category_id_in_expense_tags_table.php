<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCategoryIdInExpenseTagsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if(!Schema::hasColumn('expense_tags', 'category_id')) {
            Schema::table('expense_tags', function (Blueprint $table) {
                $table->integer('category_id')->unsigned()->after('expense_details_id')->nullable();
                $table->foreign('category_id')->references('id')->on('expense_categories');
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
        if(Schema::hasColumn('expense_tags', 'category_id')) {
            Schema::table('expense_tags', function (Blueprint $table) {
                $table->dropConstrainedForeignId('category_id');
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
