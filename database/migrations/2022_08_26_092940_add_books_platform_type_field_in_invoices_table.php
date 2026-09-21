<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBooksPlatformTypeFieldInInvoicesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('platform_type')->nullable()->after('sales_person_id');
        });

        Schema::table('invoice_item_details', function (Blueprint $table) {
            $table->string('platform_type')->nullable()->after('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('platform_type');
        });

        Schema::table('invoice_item_details', function (Blueprint $table) {
            $table->dropColumn('platform_type');
        });
    }
}
