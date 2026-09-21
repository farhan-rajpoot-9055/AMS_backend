<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddExpenseIsDefaultFieldInOrganizationTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (!Schema::hasColumn('organizations', 'expense_is_default')) {
            Schema::table('organizations', function (Blueprint $table) {
                $table->boolean('expense_is_default')->default(0)->after('readonly');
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
        if (Schema::hasColumn('organizations', 'expense_is_default')) {
            Schema::table('organizations', function (Blueprint $table) {
                $table->dropColumn('expense_is_default');
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
