<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeDateColumnNullableInExpenseDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (!Schema::hasColumn('expense_details', 'date')) {
            Schema::table('expense_details', function (Blueprint $table) {
                $table->string('date')->nullable()->change();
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
        if (Schema::hasColumn('expense_details', 'date')) {
            Schema::table('expense_details', function (Blueprint $table) {
                $table->string('date')->change();
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
