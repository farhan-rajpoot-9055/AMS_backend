<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPlatformTypeColumnInDeploymentTimesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('deployment_times', function (Blueprint $table) {
            $table->string('platform_type')->nullable()->after('is_active')->default(config('app.jsonIms'));
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('deployment_times', function (Blueprint $table) {
            $table->dropColumn('platform_type');
        });
    }
}
