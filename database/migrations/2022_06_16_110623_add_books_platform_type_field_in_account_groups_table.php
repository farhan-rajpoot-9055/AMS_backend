<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBooksPlatformTypeFieldInAccountGroupsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('account_groups','platform_type')) {
            Schema::table('account_groups', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('deletable');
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
        if(config('app.ims_books_shared_db') == false) {
            Schema::table('account_groups', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }
    }
}
