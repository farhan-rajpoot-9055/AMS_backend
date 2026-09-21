<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterTypeColumnAddGeneralEnumValueInPreferencesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('preferences', function (Blueprint $table) {
            DB::statement('ALTER TABLE preferences CHANGE type type ENUM("discount", "invoice", "purchaseorder", "salesorder", "stocktracking", "salereturnpolicy", "pdf_settings", "bill","dashboard", "estimates", "internet_connectivity", "roles", "general")');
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
            DB::statement('ALTER TABLE preferences CHANGE type type ENUM("discount", "invoice", "purchaseorder", "salesorder", "stocktracking", "salereturnpolicy", "pdf_settings", "bill","dashboard", "estimates", "internet_connectivity", "roles")');
        });
    }
}
