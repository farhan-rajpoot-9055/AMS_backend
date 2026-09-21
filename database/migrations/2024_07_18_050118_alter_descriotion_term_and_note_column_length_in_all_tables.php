<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterDescriotionTermAndNoteColumnLengthInAllTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasColumn('activity_logs', 'description')) {
            Schema::table('activity_logs', function (Blueprint $table) {
                $table->string('description', 1500)->change();
            });
        }

        if (Schema::hasColumn('advance_payments', 'terms_and_condition')) {
            Schema::table('advance_payments', function (Blueprint $table) {
                $table->string('terms_and_condition', 1500)->change();
            });
        }

        if (Schema::hasColumn('advance_payments', 'note')) {
            Schema::table('advance_payments', function (Blueprint $table) {
                $table->string('note', 1500)->change();
            });
        }

        if (Schema::hasColumn('bills', 'terms_and_condition')) {
            Schema::table('bills', function (Blueprint $table) {
                $table->string('terms_and_condition', 1500)->change();
            });
        }

        if (Schema::hasColumn('bills', 'note')) {
            Schema::table('bills', function (Blueprint $table) {
                $table->string('note', 1500)->change();
            });
        }

        if (Schema::hasColumn('bill_item_details', 'extra_description')) {
            Schema::table('bill_item_details', function (Blueprint $table) {
                $table->string('extra_description', 1500)->change();
            });
        }

        if (Schema::hasColumn('bill_payment_records', 'note')) {
            Schema::table('bill_payment_records', function (Blueprint $table) {
                $table->string('note', 1500)->change();
            });
        }

        if (Schema::hasColumn('categories', 'description')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->string('description', 1500)->change();
            });
        }

        if (Schema::hasColumn('contacts', 'note')) {
            Schema::table('contacts', function (Blueprint $table) {
                $table->string('note', 1500)->change();
            });
        }

        if (Schema::hasColumn('credit_notes', 'terms_and_condition')) {
            Schema::table('credit_notes', function (Blueprint $table) {
                $table->string('terms_and_condition', 1500)->change();
            });
        }

        if (Schema::hasColumn('credit_notes', 'customer_note')) {
            Schema::table('credit_notes', function (Blueprint $table) {
                $table->string('customer_note', 1500)->change();
            });
        }

        if (Schema::hasColumn('credit_refunds', 'note')) {
            Schema::table('credit_refunds', function (Blueprint $table) {
                $table->string('note', 1500)->change();
            });
        }

        if (Schema::hasColumn('estimates', 'terms_and_condition')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->string('terms_and_condition', 1500)->change();
            });
        }

        if (Schema::hasColumn('estimate_item_details', 'extra_description')) {
            Schema::table('estimate_item_details', function (Blueprint $table) {
                $table->string('extra_description', 1500)->change();
            });
        }

        if (Schema::hasColumn('expense_details', 'description')) {
            Schema::table('expense_details', function (Blueprint $table) {
                $table->string('description', 1500)->change();
            });
        }

        if (Schema::hasColumn('expense_types', 'description')) {
            Schema::table('expense_types', function (Blueprint $table) {
                $table->string('description', 1500)->change();
            });
        }

        if (Schema::hasColumn('future_subscriptions', 'description')) {
            Schema::table('future_subscriptions', function (Blueprint $table) {
                $table->string('description', 1500)->change();
            });
        }

        if (Schema::hasColumn('general_categories', 'description')) {
            Schema::table('general_categories', function (Blueprint $table) {
                $table->string('description', 1500)->change();
            });
        }

        if (Schema::hasColumn('general_modules', 'description')) {
            Schema::table('general_modules', function (Blueprint $table) {
                $table->string('description', 1500)->change();
            });
        }

        if (Schema::hasColumn('invoices', 'terms_and_condition')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->string('terms_and_condition', 1500)->change();
            });
        }

        if (Schema::hasColumn('invoices', 'note')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->string('note', 1500)->change();
            });
        }

        if (Schema::hasColumn('invoice_item_details', 'extra_description')) {
            Schema::table('invoice_item_details', function (Blueprint $table) {
                $table->string('extra_description', 1500)->change();
            });
        }

        if (Schema::hasColumn('invoice_payment_records', 'note')) {
            Schema::table('invoice_payment_records', function (Blueprint $table) {
                $table->string('note', 1500)->change();
            });
        }

        if (Schema::hasColumn('items', 'description')) {
            Schema::table('items', function (Blueprint $table) {
                $table->string('description', 1500)->change();
            });
        }

        if (Schema::hasColumn('items', 'notes')) {
            Schema::table('items', function (Blueprint $table) {
                $table->string('notes', 1500)->change();
            });
        }

        if (Schema::hasColumn('items', 'sales_description')) {
            Schema::table('items', function (Blueprint $table) {
                $table->string('sales_description', 1500)->change();
            });
        }

        if (Schema::hasColumn('items', 'purchase_description')) {
            Schema::table('items', function (Blueprint $table) {
                $table->string('purchase_description', 1500)->change();
            });
        }

        if (Schema::hasColumn('item_adjustments', 'description')) {
            Schema::table('item_adjustments', function (Blueprint $table) {
                $table->string('description', 1500)->change();
            });
        }

        if (Schema::hasColumn('item_groups', 'description')) {
            Schema::table('item_groups', function (Blueprint $table) {
                $table->string('description', 1500)->change();
            });
        }

        if (Schema::hasColumn('number_preferences', 'terms')) {
            Schema::table('number_preferences', function (Blueprint $table) {
                $table->string('terms', 1500)->change();
            });
        }

        if (Schema::hasColumn('organization_package_plan', 'description')) {
            Schema::table('organization_package_plan', function (Blueprint $table) {
                $table->string('description', 1500)->change();
            });
        }

        if (Schema::hasColumn('organization_package_plan_history', 'description')) {
            Schema::table('organization_package_plan_history', function (Blueprint $table) {
                $table->string('description', 1500)->change();
            });
        }

        if (Schema::hasColumn('package_item_details', 'extra_description')) {
            Schema::table('package_item_details', function (Blueprint $table) {
                $table->string('extra_description', 1500)->change();
            });
        }

        if (Schema::hasColumn('package_plans', 'description')) {
            Schema::table('package_plans', function (Blueprint $table) {
                $table->string('description', 1500)->change();
            });
        }

        if (Schema::hasColumn('preferences', 'terms')) {
            Schema::table('preferences', function (Blueprint $table) {
                $table->string('terms', 1500)->change();
            });
        }

        if (Schema::hasColumn('purchase_orders', 'terms_and_conditions')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                $table->string('terms_and_conditions', 1500)->change();
            });
        }

        if (Schema::hasColumn('purchase_order_item_details', 'extra_description')) {
            Schema::table('purchase_order_item_details', function (Blueprint $table) {
                $table->string('extra_description', 1500)->change();
            });
        }

        if (Schema::hasColumn('refunds', 'note')) {
            Schema::table('refunds', function (Blueprint $table) {
                $table->string('note', 1500)->change();
            });
        }

        if (Schema::hasColumn('release_updates', 'description')) {
            Schema::table('release_updates', function (Blueprint $table) {
                $table->string('description', 1500)->change();
            });
        }

        if (Schema::hasColumn('roles', 'description')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->string('description', 1500)->change();
            });
        }

        if (Schema::hasColumn('sales_orders', 'terms_and_condition')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                $table->string('terms_and_condition', 1500)->change();
            });
        }

        if (Schema::hasColumn('sales_orders', 'customer_note')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                $table->string('customer_note', 1500)->change();
            });
        }
        

        if (Schema::hasColumn('sales_order_item_details', 'extra_description')) {
            Schema::table('sales_order_item_details', function (Blueprint $table) {
                $table->string('extra_description', 1500)->change();
            });
        }

        if (Schema::hasColumn('sales_returns', 'return_reason_description')) {
            Schema::table('sales_returns', function (Blueprint $table) {
                $table->string('return_reason_description', 1500)->change();
            });
        }

        if (Schema::hasColumn('shipments', 'note')) {
            Schema::table('shipments', function (Blueprint $table) {
                $table->string('note', 1500)->change();
            });
        }

        if (Schema::hasColumn('shipments', 'note')) {
            Schema::table('shipments', function (Blueprint $table) {
                $table->string('note', 1500)->change();
            });
        }

        if(!Schema::hasColumn('estimates', 'notes')){
            Schema::table('estimates', function (Blueprint $table) {
                $table->string('notes', 1500)->nullable();
            });
        }

        if (Schema::hasColumn('estimates', 'customer_note')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->string('customer_note', 1500)->change();
            });
        }

        if (Schema::hasColumn('credit_note_details', 'extra_description')) {
            Schema::table('credit_note_details', function (Blueprint $table) {
                $table->string('extra_description', 1500)->change();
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
        Schema::table('all_tables', function (Blueprint $table) {
            //
        });
    }
}
