<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumnsInExpensesTable extends Migration
{
    public function up()
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->integer('expense_account_id')->unsigned()->nullable()->after('date');
            $table->foreign('expense_account_id')->references('id')->on('accounts');
            $table->string('amount')->after('description');

            $table->integer('tax_id')->unsigned()->nullable()->after('amount');
            $table->foreign('tax_id')->references('id')->on('taxes');

            $table->string('tax_value')->nullable()->after('tax_inclusive');
            $table->string('tax_type')->nullable()->after('tax_value');
            $table->string('tax_amount')->nullable()->after('tax_type');
        });

        Schema::table('expense_details', function (Blueprint $table) {
            $table->integer('expense_account_id')->unsigned()->nullable()->after('date');
            $table->foreign('expense_account_id')->references('id')->on('accounts');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['expense_account_id']);
            $table->dropColumn('expense_account_id');
            $table->dropColumn('amount');
            $table->dropForeign(['tax_id']);
            $table->dropColumn('tax_id');
            $table->dropColumn('tax_inclusive');
            $table->dropColumn('tax_value');
            $table->dropColumn('tax_type');
            $table->dropColumn('tax_amount');

        });
        Schema::table('expense_details', function (Blueprint $table) {
            $table->dropForeign(['expense_account_id']);
            $table->dropColumn('expense_account_id');

        });
    }
}
