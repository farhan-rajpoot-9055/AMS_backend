<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFieldsInOrganizationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->string('legal_name')->nullable()->after('name');
            $table->tinyInteger('number_type')->nullable()->after('license_no');
            $table->string('number_value')->nullable()->after('number_type');
            $table->string('tax_form')->nullable()->after('llc_type');
            $table->string('company_email')->nullable()->after('primary_contact_email');
            $table->string('language')->nullable()->after('phone');
            $table->string('company_street_2')->nullable()->after('company_street');
            $table->text('company_address')->nullable()->after('company_street_2');
            $table->text('customer_address')->nullable()->after('company_address');
            $table->text('legal_address')->nullable()->after('customer_address');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn('legal_name');
            $table->dropColumn('number_type');
            $table->dropColumn('number_value');
            $table->dropColumn('tax_form');
            $table->dropColumn('company_email');
            $table->dropColumn('language');
            $table->dropColumn('company_street_2');
            $table->dropColumn('company_address');
            $table->dropColumn('customer_address');
            $table->dropColumn('legal_address');
        });
    }
}
