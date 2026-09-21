<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSortOrderInInvoiceItemDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('invoice_item_details', 'extra_description')) {
            Schema::table('invoice_item_details', function (Blueprint $table) {
                $table->string('extra_description')->nullable()->after('amount');

            });
        }
        if (!Schema::hasColumn('invoice_item_details',  'sort_order')) {
            Schema::table('invoice_item_details', function (Blueprint $table) {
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
        Schema::table('invoice_item_details', function (Blueprint $table) {
            $table->dropColumn('extra_description');
            $table->dropColumn('sort_order');
        });
    }
}
