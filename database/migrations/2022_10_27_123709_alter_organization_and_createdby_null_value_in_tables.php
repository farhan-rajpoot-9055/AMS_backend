<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterOrganizationAndCreatedbyNullValueInTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('delivery_methods', function (Blueprint $table) {
//            $table->dropForeign('organization_id');
            $table->integer('organization_id')->unsigned()->nullable()->change();
//            $table->dropForeign('created_by');
            $table->integer('created_by')->unsigned()->nullable()->change();
        });

        Schema::table('invoice_terms', function (Blueprint $table) {
//            $table->dropForeign('organization_id');
            $table->integer('organization_id')->unsigned()->nullable()->change();
//            $table->dropForeign('created_by');
            $table->integer('created_by')->unsigned()->nullable()->change();
        });

        Schema::table('item_units', function (Blueprint $table) {
//            $table->dropForeign('organization_id');
            $table->integer('organization_id')->unsigned()->nullable()->change();
//            $table->dropForeign('created_by');
            $table->integer('created_by')->unsigned()->nullable()->change();
        });

        Schema::table('payment_modes', function (Blueprint $table) {
//            $table->dropForeign('organization_id');
            $table->integer('organization_id')->unsigned()->nullable()->change();
//            $table->dropForeign('created_by');
            $table->integer('created_by')->unsigned()->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::disableForeignKeyConstraints();
        Schema::table('delivery_methods', function (Blueprint $table) {
            $table->integer('organization_id')->unsigned()->nullable(false)->change();
            $table->integer('created_by')->unsigned()->nullable(false)->change();
        });
        Schema::table('invoice_terms', function (Blueprint $table) {
            $table->integer('organization_id')->unsigned()->nullable(false)->change();
            $table->integer('created_by')->unsigned()->nullable(false)->change();
        });
        Schema::table('item_units', function (Blueprint $table) {
            $table->integer('organization_id')->unsigned()->nullable(false)->change();
            $table->integer('created_by')->unsigned()->nullable(false)->change();
        });
        Schema::table('payment_modes', function (Blueprint $table) {
            $table->integer('organization_id')->unsigned()->nullable(false)->change();
            $table->integer('created_by')->unsigned()->nullable(false)->change();
        });
        Schema::enableForeignKeyConstraints();
    }
}
