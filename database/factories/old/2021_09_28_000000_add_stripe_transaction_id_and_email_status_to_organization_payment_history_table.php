<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddStripeTransactionIdAndEmailStatusToOrganizationPaymentHistoryTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('organization_payment_history', function (Blueprint $table) {
            $table->string('stripe_subscription_id')->nullable()->after('paypal_transaction_id');
            $table->boolean('email_status')->nullable()->after('enabled');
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
            $table->dropColumn('stripe_subscription_id');
            $table->dropColumn('email_status');
        });
    }
}
