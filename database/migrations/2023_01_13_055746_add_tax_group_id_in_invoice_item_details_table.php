<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTaxGroupIdInInvoiceItemDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('invoice_item_details','tax_group_id')) {
            Schema::table('invoice_item_details', function (Blueprint $table) {
                $table->integer('tax_group_id')->unsigned()->nullable()->after('tax_id');
                $table->foreign('tax_group_id')->references('id')->on('tax_group');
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
            $table->dropConstrainedForeignId('tax_group_id');
        });
    }
}
