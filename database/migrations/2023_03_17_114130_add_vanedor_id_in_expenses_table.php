<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVanedorIdInExpensesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (!Schema::hasColumns('expenses', ['vendor_id', 'vendor_name'])) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->integer('vendor_id')->unsigned()->after('currency_id')->nullable();
                $table->foreign('vendor_id')->references('id')->on('contacts');
                $table->string('vendor_name')->after('vendor_id')->nullable();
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
        if (Schema::hasColumns('expenses', ['vendor_id', 'vendor_name'])) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropConstrainedForeignId('vendor_id');
                $table->dropColumn('vendor_name');
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
