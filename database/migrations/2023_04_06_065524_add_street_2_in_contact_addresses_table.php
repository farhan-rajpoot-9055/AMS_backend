<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStreet2InContactAddressesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if(!Schema::hasColumn('contact_addresses','street_2')) {
            Schema::table('contact_addresses', function (Blueprint $table) {
                $table->string('street_2')->nullable()->after('street');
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
        if(Schema::hasColumn('contact_addresses','street_2')) {
            Schema::table('contact_addresses', function (Blueprint $table) {
                $table->dropColumn('street_2');
            });
        }
    }
}
