<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMaxLockedColumnInGeneralTableSettings extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('general_table_settings', 'max_locked_columns')) {
            Schema::table('general_table_settings', function (Blueprint $table) {
                $table->string('max_locked_columns')->nullable()->default(2)->after('preferences');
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
        if(Schema::hasColumn('general_table_settings','max_locked_columns')) {
            Schema::table('general_table_settings', function (Blueprint $table) {
                $table->dropColumn('max_locked_columns');
            });
        }
    }
}
