<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddOrganizationIdToActivityLogsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('activity_logs','organization_id')) {
            Schema::table('activity_logs', function (Blueprint $table) {
                $table->integer('organization_id')->nullable()->after('subject_id');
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
                $table->dropColumn('organization_id');
            });
        }
    }
}
