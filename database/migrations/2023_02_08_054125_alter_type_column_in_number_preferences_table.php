<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterTypeColumnInNumberPreferencesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('number_preferences', function (Blueprint $table) {
            DB::statement('ALTER TABLE number_preferences CHANGE type type ENUM("salesorder", "package", "shipment", "invoice",
             "purchaseorder", "bill", "salesreturn", "returnreceive","creditnote", "receive", "sku", "advance_invoice_payment",
              "advance_bill_payment", "estimates")');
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
            DB::statement('ALTER TABLE number_preferences CHANGE type type ENUM("salesorder", "package", "shipment", "invoice", "purchaseorder", "bill", "salesreturn", "returnreceive", "creditnote", "receive")');
        });
    }
}
