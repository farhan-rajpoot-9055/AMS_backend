<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBooksPlatformTypeFieldInAccountsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('accounts','platform_type')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('account_group_id');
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
        if(config('app.ims_books_shared_db') == false){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }
    }
}
