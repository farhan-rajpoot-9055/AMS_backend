<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class DeleteJsonFormatFromInvoiceTermsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('invoice_terms', function (Blueprint $table) {
            $table->dropColumn('terms');
            $table->string('name')->after('id');
            $table->string('value')->after('name');
            $table->boolean('deletable')->default(1)->after('value');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('invoice_terms', function (Blueprint $table) {
            $table->json('terms')->after('id');
            $table->dropColumn('name');
            $table->dropColumn('value');
            $table->dropColumn('deletable');
        });
    }
}
//2019_05_22_035725_delete_json_format_from_invoice_terms_table