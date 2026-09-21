<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIsCompoundFieldInTaxesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('taxes', 'sortorder')) {
        Schema::table('taxes', function (Blueprint $table) {
                $table->integer('sortorder')->default(0)->after('authority');
        });
        }

        Schema::table('taxes', function (Blueprint $table) {
            $table->boolean('is_compound')->default(0)->after('sortorder');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (!Schema::hasColumn('taxes', 'sortorder')) {
            Schema::table('taxes', function (Blueprint $table) {
                $table->dropColumn('sortorder');
            });
        }

        Schema::table('taxes', function (Blueprint $table) {
            $table->dropColumn('is_compound');
        });
    }
}
