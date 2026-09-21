<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddPaypalTransactionIdToOrganizationPaymentHistoryTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('organization_payment_history', function (Blueprint $table) {
            $table->longText('paypal_transaction_id')->nullable()->after('agreement_token');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('organization_payment_history', function (Blueprint $table) {
            $table->dropColumn('paypal_transaction_id');
        });
    }
}
