<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddUnfreezeTableWidthColumnInGeneralTableSettingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('general_table_settings', 'unfreez_table_width')) {
            Schema::table('general_table_settings', function (Blueprint $table) {
                $table->string('unfreez_table_width')->nullable()->after('freez_table_width');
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
        if(Schema::hasColumn('general_table_settings','unfreez_table_width')) {
            Schema::table('general_table_settings', function (Blueprint $table) {
                $table->dropColumn('unfreez_table_width');
            });
        }
    }
}
