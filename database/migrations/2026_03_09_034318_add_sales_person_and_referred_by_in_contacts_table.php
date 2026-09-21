<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddSalesPersonAndReferredByInContactsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('contacts', 'sales_person_id')) {
            Schema::table('contacts', function (Blueprint $table) {
                $table->integer('sales_person_id')->after('as_of_date')->nullable();
            });
        }
        if (!Schema::hasColumn('contacts', 'referred_by')) {
            Schema::table('contacts', function (Blueprint $table) {
                $table->string('referred_by',100)->after('sales_person_id')->nullable();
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
        if (Schema::hasColumn('contacts', 'sales_person_id')) {
            Schema::table('contacts', function (Blueprint $table) {
                $table->dropColumn('sales_person_id');
            });
        }
        if (Schema::hasColumn('contacts', 'referred_by')) {
            Schema::table('contacts', function (Blueprint $table) {
                $table->dropColumn('referred_by');
            });
        }
    }
}
