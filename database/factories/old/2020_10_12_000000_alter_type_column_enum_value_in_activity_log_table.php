<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterTypeColumnEnumValueInActivityLogTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            DB::statement("ALTER TABLE activity_logs CHANGE COLUMN type type ENUM('created', 'updated', 'deleted', 'emailed', 'viewed', 'downloaded', 'pdf', 'uploaded')");
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            DB::statement("ALTER TABLE activity_logs CHANGE COLUMN type type ENUM('created', 'updated', 'deleted', 'emailed', 'viewed', 'downloaded', 'pdf')");
        });
    }
}
