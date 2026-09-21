<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterDefaultOrganizationData extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('taxes','deletable')) {
            Schema::table('taxes', function (Blueprint $table) {
                $table->integer('deletable')->default(1)->after('authority');
            });
        }
        if (!Schema::hasColumn('delivery_methods','deletable')) {
            Schema::table('delivery_methods', function (Blueprint $table) {
                $table->integer('deletable')->default(1)->after('name');
            });
        }
        if (!Schema::hasColumn('payment_modes','deletable')) {
            Schema::table('payment_modes', function (Blueprint $table) {
                $table->integer('deletable')->default(1)->after('name');
            });
        }
        if (!Schema::hasColumn('accounts','deletable')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->integer('deletable')->default(1)->after('current_balance');
            });
        }
        if (!Schema::hasColumn('account_groups','deletable')) {
            Schema::table('account_groups', function (Blueprint $table) {
                $table->integer('deletable')->default(1)->after('type');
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
            Schema::table('taxes', function (Blueprint $table) {
                $table->dropColumn('deletable');
            });
            Schema::table('delivery_methods', function (Blueprint $table) {
                $table->dropColumn('deletable');
            });
            Schema::table('payment_modes', function (Blueprint $table) {
                $table->dropColumn('deletable');
            });
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('deletable');
            });
            Schema::table('account_groups', function (Blueprint $table) {
                $table->dropColumn('deletable');
            });
        }
    }
}
