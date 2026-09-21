<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddPlatformTypeColumnInTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('activity_logs', 'platform_type')){
            Schema::table('activity_logs', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('creator_id')->default('["ims"]');
            });
        }
    if (!Schema::hasColumn('item_groups', 'platform_type')){
            Schema::table('item_groups', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('is_active')->default('["ims"]');
            });
        }
    if (!Schema::hasColumn('organization_package_plan', 'platform_type')){
            Schema::table('organization_package_plan', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('discount')->default('["ims"]');
            });
        }
    if (!Schema::hasColumn('organization_package_plan_history', 'platform_type')){
            Schema::table('organization_package_plan_history', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('discount')->default('["ims"]');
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
        if (Schema::hasColumn('activity_logs', 'platform_type')) {
            Schema::table('activity_logs', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }
     if (Schema::hasColumn('item_groups', 'platform_type')) {
            Schema::table('item_groups', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }
     if (Schema::hasColumn('organization_package_plan', 'platform_type')) {
            Schema::table('organization_package_plan', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }
     if (Schema::hasColumn('organization_package_plan_history', 'platform_type')) {
            Schema::table('organization_package_plan_history', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }
    }
}
