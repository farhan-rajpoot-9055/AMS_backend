<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPlatformTypeColumnInImportExportLogsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('import_export_logs','platform_type')) {
            Schema::table('import_export_logs', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->default(config('app.jsonIms'));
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
        if (Schema::hasColumn('import_export_logs','platform_type')) {
            Schema::table('import_export_logs', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }
    }
}
