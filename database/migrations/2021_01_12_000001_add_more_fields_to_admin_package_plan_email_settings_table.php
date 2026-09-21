<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMoreFieldsToAdminPackagePlanEmailSettingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('admin_package_plan_email_settings', function (Blueprint $table) {
            $table->integer('first_trial_intimation_email')->nullable()->after('third_intimation_email_content');
            $table->integer('second_trial_intimation_email')->nullable()->after('first_trial_intimation_email');
            $table->integer('third_trial_intimation_email')->nullable()->after('second_trial_intimation_email');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('admin_package_plan_email_settings', function (Blueprint $table) {
            $table->dropColumn('first_trial_intimation_email')->nullable();
            $table->dropColumn('second_trial_intimation_email')->nullable();
            $table->dropColumn('third_trial_intimation_email')->nullable();
        });
    }
}
