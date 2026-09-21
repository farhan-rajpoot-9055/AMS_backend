<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMerchantIdColumnInExpensesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (!Schema::hasColumns('expenses', ['merchant_id', 'merchant_name'])) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->integer('merchant_id')->unsigned()->after('date')->nullable();
                $table->foreign('merchant_id')->references('id')->on('merchants');
                $table->string('merchant_name')->after('merchant_id')->nullable();
            });
        }

        if (Schema::hasColumn('expenses', 'merchant')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropColumn('merchant');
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
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('merchant_id');
            $table->dropColumn('merchant_name');
            $table->string('merchant');
        });
        Schema::enableForeignKeyConstraints();
    }
}
