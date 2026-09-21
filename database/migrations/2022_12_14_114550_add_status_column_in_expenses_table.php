<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStatusColumnInExpensesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (!Schema::hasColumn('expenses', 'deletable'))
        {
            Schema::table('expenses', function (Blueprint $table) {
                $table->enum('status', ['unreported', 'unsubmitted', 'approved', 'expired'])->after('itemize');
            });
        }

//        if (!Schema::hasColumn('trips', 'deletable'))
//        {
//            Schema::table('trips', function (Blueprint $table) {
//                $table->enum('status', ['draft', 'awaiting approval', 'recalled', 'approved', 'rejected', 'cancelled', 'closed'])->after('business_purpose');
//            });
//        }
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
        if (Schema::hasColumn('expenses', 'status')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
//        Schema::table('trips', function (Blueprint $table) {
//            $table->dropColumn('status');
//        });
        Schema::enableForeignKeyConstraints();
    }
}
