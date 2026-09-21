<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AlterAccountGroupIdColumnInAccountsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('accounts', function (Blueprint $table) {
            // Make the account_group_id column nullable
            $table->unsignedBigInteger('account_group_id')->nullable()->change();
        });

        // Update the account_group_id to null where it is 0
        DB::table('accounts')->where('account_group_id', 0)->update(['account_group_id' => null]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Update the account_group_id to 0 where it is null
        DB::table('accounts')->whereNull('account_group_id')->update(['account_group_id' => 0]);

        Schema::table('accounts', function (Blueprint $table) {
            // Make the account_group_id column not nullable
            $table->unsignedBigInteger('account_group_id')->nullable(false)->change();
        });
    }
}
