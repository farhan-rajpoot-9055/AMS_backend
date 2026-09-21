<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterTypeColumnInPreferencesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        Schema::table('preferences', function (Blueprint $table) {
            DB::statement('ALTER TABLE preferences CHANGE type type ENUM("discount", "invoice", "purchaseorder", "salesorder", "stocktracking", "salereturnpolicy", "pdf_settings", "bill","dashboard", "estimates", "roles")');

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
        Schema::table('preferences', function (Blueprint $table) {
            DB::statement('ALTER TABLE preferences CHANGE type type ENUM("discount", "invoice", "purchaseorder", "salesorder", "stocktracking", "salereturnpolicy", "pdf_settings", "bill","dashboard", "estimates")');
        });
        Schema::enableForeignKeyConstraints();
    }
}
