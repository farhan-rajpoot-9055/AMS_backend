<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterTypeEnumValueInNumberPreferencesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('number_preferences', function (Blueprint $table) {
            DB::statement("ALTER TABLE number_preferences CHANGE COLUMN type type ENUM('salesorder', 'package', 'shipment', 'invoice', 'purchaseorder', 'bill', 'salesreturn', 'returnreceive', 'creditnote', 'receive','sku', 'advance_invoice_payment', 'advance_bill_payment')");
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('number_preferences', function (Blueprint $table) {
            DB::statement("ALTER TABLE number_preferences CHANGE COLUMN type type ENUM('salesorder', 'package', 'shipment', 'invoice', 'purchaseorder', 'bill', 'salesreturn', 'returnreceive', 'creditnote', 'receive', 'sku')");
        });
    }
}
