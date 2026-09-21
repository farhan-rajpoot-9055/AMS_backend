<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterPaidIdIntoForeginKeyInExpensesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (!Schema::hasColumn('expenses','payment_mode_id')){
            Schema::table('expenses', function (Blueprint $table) {
                $table->integer('payment_mode_id')->unsigned()->after('report_id')->nullable();
                $table->foreign('payment_mode_id')->references('id')->on('payment_modes');
            });
        }

        if (Schema::hasColumn('expenses','paid_id')){
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropColumn('paid_id');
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
        if (Schema::hasColumn('expenses','payment_mode_id')){
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropConstrainedForeignId('payment_mode_id');
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
