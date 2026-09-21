<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReferenceColumnInBillsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('bills', 'reference')) {
            Schema::table('bills', function (Blueprint $table) {
                $table->string('reference')->nullable()->after('terms_and_condition');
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
        if (Schema::hasColumn('bills', 'reference')) {
            Schema::table('bills', function (Blueprint $table) {
                $table->dropColumn('reference');
            });
        }
    }
}
