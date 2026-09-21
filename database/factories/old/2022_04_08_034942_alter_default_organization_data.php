<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterDefaultOrganizationData extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('taxes', function (Blueprint $table) {
            $table->integer('deletable')->default(1)->after('authority');
        });
        Schema::table('delivery_methods', function (Blueprint $table) {
            $table->integer('deletable')->default(1)->after('name');
        });
//        Schema::table('payment_modes', function (Blueprint $table) {
//            $table->integer('deletable')->default(1)->after('name');
//        });
        Schema::table('accounts', function (Blueprint $table) {
            $table->integer('deletable')->default(1)->after('current_balance');
        });
        Schema::table('account_groups', function (Blueprint $table) {
            $table->integer('deletable')->default(1)->after('type');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('taxes', function (Blueprint $table) {
            $table->dropColumn('deletable');
        });
        Schema::table('delivery_methods', function (Blueprint $table) {
            $table->dropColumn('deletable');
        });
//        Schema::table('payment_modes', function (Blueprint $table) {
//            $table->dropColumn('deletable');
//        });
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn('deletable');
        });
        Schema::table('account_groups', function (Blueprint $table) {
            $table->dropColumn('deletable');
        });
    }
}
