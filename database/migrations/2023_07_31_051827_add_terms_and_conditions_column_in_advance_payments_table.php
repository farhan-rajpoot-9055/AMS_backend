<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTermsAndConditionsColumnInAdvancePaymentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        if (!Schema::hasColumn('advance_payments','terms_and_condition')) {
            Schema::table('advance_payments', function (Blueprint $table) {
                $table->longText('terms_and_condition')->nullable()->after('note');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {

        if (Schema::hasColumn('advance_payments','terms_and_condition')) {
            Schema::table('advance_payments', function (Blueprint $table) {
                $table->dropColumn('terms_and_condition');
            });
        }
    }
}
