<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPlatformTypeColumnInPreferencesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
            if (!Schema::hasColumn('preferences', 'platform_type'))
            {
                Schema::table('preferences', function (Blueprint $table) {
                    $table->string('platform_type')->nullable()->after('organization_id')->default(config('app.jsonIms'));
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
        Schema::table('preferences', function (Blueprint $table) {
            $table->dropColumn('platform_type'); 
        });
    }
}
