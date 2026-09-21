<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCustomerIdInExpensesTable extends Migration
{
    /**
    * Run the migrations.
    *
    * @return void
    */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (!Schema::hasColumns('expenses', ['customer_id', 'customer_name'])) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->integer('customer_id')->unsigned()->after('currency_id')->nullable();
                $table->foreign('customer_id')->references('id')->on('contacts');
                $table->string('customer_name')->after('customer_id')->nullable();
                $table->string('is_personal')->default(0)->after('id')->nullable();
                $table->string('billable')->default(0)->after('customer_name')->nullable();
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
        if (Schema::hasColumns('expenses', ['customer_id', 'customer_name'])) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropConstrainedForeignId('customer_id');
                $table->dropColumn('customer_name');
                $table->dropColumn('is_personal');
                $table->dropColumn('billable');
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
