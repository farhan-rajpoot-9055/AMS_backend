<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBooksPlatformTypeFieldInItemUnitsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('item_units', function (Blueprint $table) {
            $table->string('platform_type')->nullable()->after('organization_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('item_units', 'platform_type')) {
            Schema::table('item_units', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }
    }
}
