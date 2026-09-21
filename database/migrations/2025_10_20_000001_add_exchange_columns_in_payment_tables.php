<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddExchangeColumnsInPaymentTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('advance_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('advance_payments', 'exchanged_payment')) {
                $table->double('exchanged_payment')->nullable()->after('payment');
            }
            if (!Schema::hasColumn('advance_payments', 'exchange_rate')) {
                $table->double('exchange_rate')->nullable()->after('exchanged_payment');
            }
        });
        Schema::table('invoice_payment_records', function (Blueprint $table) {
            if (!Schema::hasColumn('invoice_payment_records', 'exchanged_payment_made')) {
                $table->double('exchanged_payment_made')->nullable()->after('payment_made');
            }
        });
        Schema::table('credit_notes', function (Blueprint $table) {
            if (!Schema::hasColumn('credit_notes', 'exchanged_deductions')) {
                $table->double('exchanged_deductions')->nullable()->after('deductions');
            }
            if (!Schema::hasColumn('credit_notes', 'exchanged_issued_credits')) {
                $table->double('exchanged_issued_credits')->nullable()->after('issued_credits');
            }
        });
        Schema::table('credit_note_details', function (Blueprint $table) {
            if (!Schema::hasColumn('credit_note_details', 'exchanged_adjustment_amount')) {
                $table->double('exchanged_adjustment_amount')->nullable()->after('adjustment_amount');
            }
            if (!Schema::hasColumn('credit_note_details', 'exchanged_adjustment')) {
                $table->double('exchanged_adjustment')->nullable()->after('adjustment');
            }
        });
        Schema::table('credit_refunds', function (Blueprint $table) {
            if (!Schema::hasColumn('credit_refunds', 'exchanged_refund_credits')) {
                $table->double('exchanged_refund_credits')->nullable()->after('refund_credits');
            }
        });
        Schema::table('credit_utilize', function (Blueprint $table) {
            if (!Schema::hasColumn('credit_utilize', 'exchanged_used_credits')) {
                $table->double('exchanged_used_credits')->nullable()->after('used_credits');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('advance_payments', function (Blueprint $table) {
            if(Schema::hasColumn('advance_payments', 'exchanged_payment')) {
                $table->dropColumn('exchanged_payment');
            }
            if(Schema::hasColumn('advance_payments', 'exchange_rate')) {
                $table->dropColumn('exchange_rate');
            }
        });
        Schema::table('invoice_payment_records', function (Blueprint $table) {
            if(Schema::hasColumn('invoice_payment_records', 'exchanged_payment_made')) {
                $table->dropColumn('exchanged_payment_made');
            }
        });
        Schema::table('credit_notes', function (Blueprint $table) {
            if(Schema::hasColumn('credit_notes', 'exchanged_deductions')) {
                $table->dropColumn('exchanged_deductions');
            }
            if(Schema::hasColumn('credit_notes', 'exchanged_issued_credits')) {
                $table->dropColumn('exchanged_issued_credits');
            }
        });
        Schema::table('credit_note_details', function (Blueprint $table) {
            if(Schema::hasColumn('credit_note_details', 'exchanged_adjustment_amount')) {
                $table->dropColumn('exchanged_adjustment_amount');
            }
            if(Schema::hasColumn('credit_note_details', 'exchanged_adjustment')) {
                $table->dropColumn('exchanged_adjustment');
            }
        });
        Schema::table('credit_refunds', function (Blueprint $table) {
            if(Schema::hasColumn('credit_refunds', 'exchanged_refund_credits')) {
                $table->dropColumn('exchanged_refund_credits');
            }
        });
        Schema::table('credit_utilize', function (Blueprint $table) {
            if(Schema::hasColumn('credit_utilize', 'exchanged_used_credits')) {
                $table->dropColumn('exchanged_used_credits');
            }
        });
    }

}
