<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddPackageDurationToOrganizationPackagePlanHistoryColumnTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('organization_package_plan_history','package_duration')) {
            Schema::table('organization_package_plan_history', function (Blueprint $table) {
                $table->string('package_duration')->nullable()->after('price');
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
        Schema::table('organization_package_plan_history', function (Blueprint $table) {
            $table->dropColumn('package_duration');
        });
    }
}
