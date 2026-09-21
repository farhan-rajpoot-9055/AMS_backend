<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterTypeColumnEnumValueInPreferencesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('preferences', function (Blueprint $table) {
            DB::statement('ALTER TABLE preferences CHANGE type type ENUM("discount", "invoice", "purchaseorder", "salesorder", "stocktracking", "salereturnpolicy", "pdf_settings")');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('preferences', function (Blueprint $table) {
            DB::statement('ALTER TABLE preferences CHANGE type type ENUM("discount", "invoice", "purchaseorder", "salesorder", "stocktracking", "salereturnpolicy")');
        });
    }
}
