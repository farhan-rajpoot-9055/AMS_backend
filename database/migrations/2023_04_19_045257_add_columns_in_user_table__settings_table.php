<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumnsInUserTableSettingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if(!Schema::hasColumn('user_table_settings','freez_table_width')) {
            Schema::table('user_table_settings', function (Blueprint $table) {
                $table->string('freez_table_width')->nullable()->after('preferences');
            });
        }
        if(!Schema::hasColumn('user_table_settings','action_preference')) {
            Schema::table('user_table_settings', function (Blueprint $table) {
                $table->string('action_preference')->nullable()->after('freez_table_width');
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
        if(Schema::hasColumn('user_table_settings','freez_table_width')) {
            Schema::table('user_table_settings', function (Blueprint $table) {
                $table->dropColumn('freez_table_width');
            });
        }

        if(Schema::hasColumn('user_table_settings','action_preference')) {
            Schema::table('user_table_settings', function (Blueprint $table) {
                $table->dropColumn('action_preference');
            });
        }
    }
}
