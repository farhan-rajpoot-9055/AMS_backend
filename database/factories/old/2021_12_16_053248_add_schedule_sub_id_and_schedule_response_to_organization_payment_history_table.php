<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddScheduleSubIdAndScheduleResponseToOrganizationPaymentHistoryTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('organization_payment_history', function (Blueprint $table) {
            $table->string('schedule_subscription_id')->nullable()->after('email_status');
            $table->json('schedule_subscription_response')->nullable()->after('email_status');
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
            $table->dropColumn('schedule_subscription_id');
            $table->dropColumn('schedule_subscription_response');
        });
    }
}
