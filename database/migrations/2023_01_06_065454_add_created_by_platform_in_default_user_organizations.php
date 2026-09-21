<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCreatedByPlatformInDefaultUserOrganizations extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('default_user_organizations', function (Blueprint $table) {
            $table->string('created_by_platform')->nullable()->after('platform_type')->default(config('app.jsonIms'));
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('default_user_organizations', function (Blueprint $table) {
            $table->dropColumn('created_by_platform');
        });
    }
}
