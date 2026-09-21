<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterTypeColumnEnum2ValueInActivityLogsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('activity_logs')) {
            Schema::table('activity_logs', function (Blueprint $table) {
                DB::statement("ALTER TABLE activity_logs CHANGE COLUMN type type ENUM('created', 'updated', 'deleted', 'emailed', 'viewed', 'downloaded', 'pdf')");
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
        if (config('app.ims_books_shared_db') == false) {
            Schema::table('activity_logs', function (Blueprint $table) {
                DB::statement("ALTER TABLE activity_logs CHANGE COLUMN type type ENUM('created', 'updated', 'deleted', 'emailed')");
            });
        }
    }
}
