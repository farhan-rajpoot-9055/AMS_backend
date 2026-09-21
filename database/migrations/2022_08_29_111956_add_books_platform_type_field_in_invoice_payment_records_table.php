<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBooksPlatformTypeFieldInInvoicePaymentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('invoice_payment_records', function (Blueprint $table) {
            $table->string('platform_type')->nullable()->after('currency_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('invoice_payment_records', 'platform_type')) {
            Schema::table('invoice_payment_records', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }
    }
}
