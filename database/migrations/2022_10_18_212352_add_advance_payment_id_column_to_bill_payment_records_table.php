<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAdvancePaymentIdColumnToBillPaymentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if (!Schema::hasColumns('bill_payment_records',['advance_payment_id','payment_no'])) {
        Schema::table('bill_payment_records', function (Blueprint $table) {
            $table->integer('advance_payment_id')->nullable()->after('is_active');
            $table->integer('payment_no')->nullable()->after('advance_payment_id');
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
        Schema::table('bill_payment_records', function (Blueprint $table) {
            $table->dropColumn('advance_payment_id');
            $table->dropColumn('payment_no');
        });
    }
}
