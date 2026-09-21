<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSortOrderColumnToInvoicesAndBillsDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('bill_item_details','sort_order')) {
            Schema::table('bill_item_details', function (Blueprint $table) {
                $table->integer('sort_order')->default(0)->after('extra_description');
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
            $table->dropColumn('sort_order');
        });
    }
}
