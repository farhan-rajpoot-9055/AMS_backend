<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class DeleteInvoiceTermIdAddInvoiceTermNameAndInvoiceTermValueToInvoicesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('invoices', function (Blueprint $table) {
//            $table->dropForeign(['invoice_term_id']);
//            $table->dropColumn('invoice_term_id');
//            $table->string('invoice_term_name')->nullable()->after('warehouse_id');
//            for books only
            $table->string('invoice_term_name')->nullable()->after('is_active');

            $table->string('invoice_term_value')->nullable()->after('invoice_term_name');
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
//            $table->dropColumn('invoice_term_name');
//            $table->dropColumn('invoice_term_value');
//            $table->integer('invoice_term_id')->unsigned()->nullable()->after('warehouse_id');
            //            for books only
            $table->integer('invoice_term_id')->unsigned()->nullable()->after('is_active');
            $table->foreign('invoice_term_id')->references('id')->on('invoice_terms');
        });
    }
}
//2019_05_23_043127_delete_invoice_term_id_add_invoice_term_name_and_invoice_term_value_to_invoices_table