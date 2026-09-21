<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterBillsInvoicesItemDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('bill_item_details','extra_description')) {
            Schema::table('bill_item_details', function (Blueprint $table) {
                $table->string('extra_description')->nullable()->after('tax_rate');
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

        Schema::table('bill_item_details', function (Blueprint $table) {
            $table->dropColumn('extra_description');
        });
    }
}
