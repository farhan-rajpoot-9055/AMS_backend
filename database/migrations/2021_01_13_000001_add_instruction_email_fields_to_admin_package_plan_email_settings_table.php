<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddInstructionEmailFieldsToAdminPackagePlanEmailSettingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('admin_package_plan_email_settings', function (Blueprint $table) {
            $table->integer('first_instruction_email')->nullable()->after('third_trial_intimation_email');
            $table->integer('second_instruction_email')->nullable()->after('first_instruction_email');
            $table->integer('third_instruction_email')->nullable()->after('second_instruction_email');
            $table->integer('fourth_instruction_email')->nullable()->after('third_instruction_email');
            $table->integer('feed_back_email')->nullable()->after('fourth_instruction_email');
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
            $table->dropColumn('first_instruction_email');
            $table->dropColumn('second_instruction_email');
            $table->dropColumn('third_instruction_email');
            $table->dropColumn('fourth_instruction_email');
            $table->dropColumn('feed_back_email');
        });
    }
}
