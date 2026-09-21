<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddModuleTypeColumnInGeneralModulesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('general_modules', function (Blueprint $table) {
            $table->enum('module_type', ['shared', 'books', 'expense'])->nullable()->after('active');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('general_modules', function (Blueprint $table) {
            $table->dropColumn('module_type');
        });
    }
}
