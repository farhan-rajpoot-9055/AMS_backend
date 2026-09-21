<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddPackageDurationToOrganizationPackagePlan2Table extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('organization_package_plan','package_duration')) {
            Schema::table('organization_package_plan', function (Blueprint $table) {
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
        Schema::table('organization_package_plan', function (Blueprint $table) {
            $table->dropColumn('package_duration');
        });
    }
}
