<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterModuleTypeColumnEnumValueInGeneralModulesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        Schema::table('general_modules', function (Blueprint $table) {
            DB::statement('ALTER TABLE general_modules CHANGE module_type module_type ENUM("shared", "books", "expense","ims")');

        });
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
        Schema::table('general_modules', function (Blueprint $table) {
            DB::statement('ALTER TABLE general_modules CHANGE  module_type module_type ENUM("shared", "books", "expense")');
        });
        Schema::enableForeignKeyConstraints();

    }
}
