<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddTypeInTaxesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('taxes', 'type')) {
            Schema::table('taxes', function (Blueprint $table) {
                $table->string('type',15)->after('rate')->default('percentage');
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
        if (Schema::hasColumn('taxes', 'type')) {
            Schema::table('taxes', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }
}
