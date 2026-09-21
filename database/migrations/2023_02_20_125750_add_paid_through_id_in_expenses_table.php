<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPaidThroughIdInExpensesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (!Schema::hasColumn('expenses', 'paid_through_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->integer('paid_through_id')->after('payment_mode_id')->nullable();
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
        if (Schema::hasColumn('expenses', 'paid_through_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropColumn('paid_through_id');
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
