<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterModuleNameColumnInEmailHistoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasColumn('email_histories', 'module_name')) {
            Schema::table('email_histories', function (Blueprint $table) {
                $table->renameColumn('module_name', 'module');
            });
        }
        if (Schema::hasColumn('email_histories', 'module')) {
            Schema::table('email_histories', function (Blueprint $table) {
                $table->string('module', 100)->change();
            });
        }
        if (Schema::hasColumn('email_histories', 'mail_body')) {
            Schema::table('email_histories', function (Blueprint $table) {
                $table->longText('mail_body')->change();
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
        if (Schema::hasColumn('email_histories', 'module')) {
            Schema::table('email_histories', function (Blueprint $table) {
                $table->renameColumn('module', 'module_name');
            });
        }
        if (Schema::hasColumn('email_histories', 'module_name')) {
            Schema::table('email_histories', function (Blueprint $table) {
                $table->string('module_name')->change();
            });
        }
        if (Schema::hasColumn('email_histories', 'mail_body')) {
            Schema::table('email_histories', function (Blueprint $table) {
                $table->string('mail_body')->change();
            });
        }
    }
}
