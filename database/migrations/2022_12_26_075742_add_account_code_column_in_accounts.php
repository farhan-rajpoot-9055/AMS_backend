<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAccountCodeColumnInAccounts extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (!Schema::hasColumn('accounts', 'account_code')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->string('account_code')->nullable()->after('title');
            });
        }
        if (!Schema::hasColumn('accounts', 'currency')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->integer('currency')->unsigned()->nullable()->after('account_code');
                $table->foreign('currency')->references('id')->on('currencies');
            });
        }
        if (!Schema::hasColumn('accounts', 'currency')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->string('description')->nullable()->after('currency');
            });
        }

        if (Schema::hasColumn('account_groups', 'type')) {
            Schema::table('account_groups', function (Blueprint $table) {
                DB::statement("ALTER TABLE account_groups CHANGE COLUMN type type ENUM('sales', 'purchase', 'paid_through')");
            });
        }
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::disableForeignKeyConstraints();
        if (Schema::hasColumn('accounts','account_code')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('account_code');
            });
        }
        if (Schema::hasColumn('accounts','currency')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropConstrainedForeignId('currency');
            });
        }
        if (Schema::hasColumn('accounts', 'currency')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('description');
            });
        }

        if (Schema::hasColumn('account_groups', 'type')) {
            Schema::table('account_groups', function (Blueprint $table) {
                DB::statement("ALTER TABLE account_groups CHANGE COLUMN type type ENUM('sales', 'purchase')");
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
