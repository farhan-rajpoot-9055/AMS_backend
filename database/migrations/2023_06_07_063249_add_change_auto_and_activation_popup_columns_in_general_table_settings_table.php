<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddChangeAutoAndActivationPopupColumnsInGeneralTableSettingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('general_table_settings', 'change_auto')) {
            Schema::table('general_table_settings', function (Blueprint $table) {
                $table->string('change_auto')->nullable()->default('manual')->after('max_locked_columns');
            });
        }
        if (!Schema::hasColumn('general_table_settings', 'activation_popup')) {
            Schema::table('general_table_settings', function (Blueprint $table) {
                $table->boolean('activation_popup')->nullable()->default(0)->after('change_auto');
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
        if(Schema::hasColumn('general_table_settings','change_auto')) {
            Schema::table('general_table_settings', function (Blueprint $table) {
                $table->dropColumn('change_auto');
            });
        }

        if(Schema::hasColumn('general_table_settings','activation_popup')) {
            Schema::table('general_table_settings', function (Blueprint $table) {
                $table->dropColumn('activation_popup');
            });
        }
    }
}
