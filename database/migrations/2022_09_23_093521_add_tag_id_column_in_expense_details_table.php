<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTagIdColumnInExpenseDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (!Schema::hasColumn('expense_details', 'expense_tag_id')) {
            Schema::table('expense_details', function (Blueprint $table) {
                $table->integer('expense_tag_id')->unsigned()->after('tax_amount')->nullable();
                $table->foreign('expense_tag_id')->references('id')->on('tags');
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
        if (Schema::hasColumn('expense_details', 'expense_tag_id')) {
            Schema::table('expense_details', function (Blueprint $table) {
                $table->dropConstrainedForeignId('expense_tag_id');
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
