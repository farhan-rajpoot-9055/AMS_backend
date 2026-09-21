<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddInvoiceTermNameColumnInBillsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumns('bills',['invoice_term_name','invoice_term_value'])) {
            Schema::table('bills', function (Blueprint $table) {
                $table->string('invoice_term_name')->nullable()->after('is_active');
                $table->string('invoice_term_value')->nullable()->after('invoice_term_name');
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
        if (config('app.ims_books_shared_db') == false) {
            Schema::table('bills', function (Blueprint $table) {
                $table->dropColumn('invoice_term_name');
                $table->dropColumn('invoice_term_value');
            });
        }
    }
}
