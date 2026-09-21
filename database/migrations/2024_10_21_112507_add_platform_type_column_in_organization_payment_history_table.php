<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPlatformTypeColumnInOrganizationPaymentHistoryTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        if (Schema::hasTable('organization_payment_history')
            && !Schema::hasColumn('organization_payment_history','platform_type')) {
            Schema::table('organization_payment_history', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->default(config('app.jsonIms'));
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
        if (Schema::hasColumn('organization_payment_history','platform_type')) {
            Schema::table('organization_payment_history', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }
    }
}
