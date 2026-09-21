<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterDateColumnInExpensesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (Schema::hasColumn('expenses', 'date')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dateTime('date')->change();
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
        if (Schema::hasColumn('expenses', 'date')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->date('date')->change();
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
