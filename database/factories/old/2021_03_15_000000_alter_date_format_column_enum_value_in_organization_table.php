<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterDateFormatColumnEnumValueInOrganizationTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('organizations', function (Blueprint $table) {
            DB::statement("ALTER TABLE organizations CHANGE date_format date_format ENUM(
                'short1', 'short2', 'short3',
                'medium1', 'medium2', 'medium3',
                'long1', 'long2', 'long3', 'long4', 'long5', 'long6'
            )");
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('organizations', function (Blueprint $table) {
            DB::statement("ALTER TABLE organizations CHANGE date_format date_format ENUM('short1', 'short2', 'short3',
                'medium1', 'medium2', 'medium3',
                'long1', 'long2', 'long3', 'long4', 'long5')");
        });
    }
}
