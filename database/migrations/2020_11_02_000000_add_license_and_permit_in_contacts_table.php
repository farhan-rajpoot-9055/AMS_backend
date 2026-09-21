<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddLicenseAndPermitInContactsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->string('license_no')->nullable()->after('payment_terms');
            $table->string('permit_no')->nullable()->after('license_no');
            $table->string('work_phone_secondary')->nullable()->after('permit_no');
            $table->string('mobile_secondary')->nullable()->after('work_phone_secondary');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn('license_no');
            $table->dropColumn('permit_no');
            $table->dropColumn('work_phone_secondary');
            $table->dropColumn('mobile_secondary');
        });
    }
}
