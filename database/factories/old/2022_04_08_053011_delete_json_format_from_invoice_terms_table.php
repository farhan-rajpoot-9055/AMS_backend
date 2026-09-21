<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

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
