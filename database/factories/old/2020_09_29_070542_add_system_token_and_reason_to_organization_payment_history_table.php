<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddSystemTokenAndReasonToOrganizationPaymentHistoryTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('organization_payment_history', function (Blueprint $table) {
            $table->json('response')->nullable()->after('response_status');
            $table->longText('system_token')->nullable()->after('agreement_token');
            $table->string('reason')->nullable()->after('system_token');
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
            $table->dropColumn('response');
            $table->dropColumn('system_token');
            $table->dropColumn('reason');
        });
    }
}
