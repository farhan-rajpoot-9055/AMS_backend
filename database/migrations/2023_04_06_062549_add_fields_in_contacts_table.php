<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFieldsInContactsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        Schema::table('contacts', function (Blueprint $table) {
            if(!Schema::hasColumn('contacts','Social_security_no')){
                $table->string('social_security_no')->nullable()->after('contact_type_id');
            }
            if(!Schema::hasColumn('contacts','language')) {
                $table->string('language')->nullable()->after('social_security_no');
            }
            if(!Schema::hasColumn('contacts','fax')) {
                $table->string('fax')->nullable()->after('language');
            }
            if(!Schema::hasColumn('contacts','other_contacts')) {
                $table->string('other_contacts')->nullable()->after('fax');
            }
            if(!Schema::hasColumn('contacts','payment_mode_id')) {
                $table->integer('payment_mode_id')->unsigned()->after('other_contacts')->nullable();
                $table->foreign('payment_mode_id')->references('id')->on('payment_modes');
            }
            if(!Schema::hasColumn('contacts','account_no')) {
                $table->string('account_no')->nullable()->after('payment_mode_id');
            }
            if(!Schema::hasColumn('contacts','billing_per_hour')) {
                $table->string('billing_per_hour')->nullable()->after('account_no');
            }
            if(!Schema::hasColumn('contacts','track_payment')) {
                $table->boolean('track_payment')->nullable()->after('billing_per_hour');
            }
            if(!Schema::hasColumn('contacts','opening_balance')) {
                $table->string('opening_balance')->nullable()->after('track_payment');
            }
            if(!Schema::hasColumn('contacts','as_of_date')) {
                $table->timestamp('as_of_date')->nullable()->after('platform_type');
            }
            if(!Schema::hasColumn('contacts','tax_exempt')) {
                $table->boolean('tax_exempt')->nullable()->after('opening_balance');
            }
            if(!Schema::hasColumn('contacts','reason_exemption')) {
                $table->string('reason_exemption')->nullable()->after('tax_exempt');
            }
            if(!Schema::hasColumn('contacts','exemption_details')) {
                $table->string('exemption_details')->nullable()->after('reason_exemption');
            }
            if(!Schema::hasColumn('contacts','tax_rate')) {
                $table->double('tax_rate')->nullable()->after('exemption_details');
            }
            if(!Schema::hasColumn('contacts','same_as_billing')) {
                $table->boolean('same_as_billing')->nullable()->after('tax_rate');
            }

        });
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::disableForeignKeyConstraints();
        Schema::table('contacts', function (Blueprint $table) {
            if(Schema::hasColumn('contacts','Social_security_no')) {
                $table->dropColumn('social_security_no');
            }
            if(Schema::hasColumn('contacts','language')) {
                $table->dropColumn('language');
            }
            if(Schema::hasColumn('contacts','fax')) {
                $table->dropColumn('fax');
            }
            if(Schema::hasColumn('contacts','other_contacts')) {
                $table->dropColumn('other_contacts');
            }
            if(Schema::hasColumn('contacts','tax_group_id')) {
                $table->dropColumn('tax_group_id');
            }
            if(Schema::hasColumn('contacts','account_no')) {
                $table->dropColumn('account_no');
            }
            if(Schema::hasColumn('contacts','billing_per_hour')) {
                $table->dropColumn('billing_per_hour');
            }
            if(Schema::hasColumn('contacts','track_payment')) {
                $table->dropColumn('track_payment');
            }
            if(Schema::hasColumn('contacts','opening_balance')) {
                $table->dropColumn('opening_balance');
            }
            if(Schema::hasColumn('contacts','as_of_date')) {
                $table->dropColumn('as_of_date');
            }
            if(Schema::hasColumn('contacts','tax_exempt')) {
                $table->dropColumn('tax_exempt');
            }
            if(Schema::hasColumn('contacts','reason_exemption')) {
                $table->dropColumn('reason_exemption');
            }
            if(Schema::hasColumn('contacts','exemption_details')) {
                $table->dropColumn('exemption_details');
            }
            if(Schema::hasColumn('contacts','tax_rate')) {
                $table->dropColumn('tax_rate');
            }
            if(Schema::hasColumn('contacts','same_as_billing')) {
                $table->dropColumn('same_as_billing');
            }
        });
        Schema::enableForeignKeyConstraints();
    }
}
