<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPlatformTypeColumnInPackagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        if (!Schema::hasColumn('backorder_dropship', 'platform_type'))
        {
            Schema::table('backorder_dropship', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('bill_payment_records', 'platform_type'))
        {
            Schema::table('bill_payment_records', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('bill_receive', 'platform_type'))
        {
            Schema::table('bill_receive', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('contact_addresses', 'platform_type'))
        {
            Schema::table('contact_addresses', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }

        if (!Schema::hasColumn('contact_custom_fields', 'platform_type'))
        {
            Schema::table('contact_custom_fields', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('contact_persons', 'platform_type'))
        {
            Schema::table('contact_persons', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('contact_preference_custom_fields', 'platform_type'))
        {
            Schema::table('contact_preference_custom_fields', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('contact_types', 'platform_type'))
        {
            Schema::table('contact_types', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('contact_type');
            });
        }
        if (!Schema::hasColumn('credit_notes', 'platform_type'))
        {
            Schema::table('credit_notes', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('credit_note_date');
            });
        }
        if (!Schema::hasColumn('credit_note_details', 'platform_type'))
        {
            Schema::table('credit_note_details', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('adjustement_criteria');
            });
        }
        if (!Schema::hasColumn('credit_refunds', 'platform_type'))
        {
            Schema::table('credit_refunds', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('credit_utilize', 'platform_type'))
        {
            Schema::table('credit_utilize', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('default_user_organizations', 'platform_type'))
        {
            Schema::table('default_user_organizations', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('default_organization_id');
            });
        }
        if (!Schema::hasColumn('delivery_methods', 'platform_type'))
        {
            Schema::table('delivery_methods', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('estimates', 'platform_type'))
        {
            Schema::table('estimates', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('expenses', 'platform_type'))
        {
            Schema::table('expenses', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('expense_categories', 'platform_type'))
        {
            Schema::table('expense_categories', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('expense_details', 'platform_type'))
        {
            Schema::table('expense_details', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('expense_types', 'platform_type'))
        {
            Schema::table('expense_types', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('invites', 'platform_type'))
        {
            Schema::table('invites', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('invoice_payment_records', 'platform_type'))
        {
            Schema::table('invoice_payment_records', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }

        if (!Schema::hasColumn('item_adjustments', 'platform_type'))
        {
            Schema::table('item_adjustments', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('item_adjustment_details', 'platform_type'))
        {
            Schema::table('item_adjustment_details', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }

        if (!Schema::hasColumn('item_group_tax', 'platform_type'))
        {
            Schema::table('item_group_tax', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('item_primary_images', 'platform_type'))
        {
            Schema::table('item_primary_images', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('item_units', 'platform_type'))
        {
            Schema::table('item_units', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('last_sku_records', 'platform_type'))
        {
            Schema::table('last_sku_records', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }

        if (!Schema::hasColumn('number_preferences', 'platform_type'))
        {
            Schema::table('number_preferences', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('organizations', 'platform_type'))
        {
            Schema::table('organizations', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('is_default');
            });
        }

        if (!Schema::hasColumn('organization_user', 'platform_type'))
        {
            Schema::table('organization_user', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('status');
            });
        }
        if (!Schema::hasColumn('packages', 'platform_type'))
        {
            Schema::table('packages', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('package_item_details', 'platform_type'))
        {
            Schema::table('package_item_details', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('package_plans', 'platform_type'))
        {
            Schema::table('package_plans', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('admin_user_id');
            });
        }
        if (!Schema::hasColumn('receives', 'platform_type'))
        {
            Schema::table('receives', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('is_active');
            });
        }
        if (!Schema::hasColumn('receive_item_details', 'platform_type'))
        {
            Schema::table('receive_item_details', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('is_active');
            });
        }
        if (!Schema::hasColumn('refunds', 'platform_type'))
        {
            Schema::table('refunds', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }

        if (!Schema::hasColumn('return_receives', 'platform_type'))
        {
            Schema::table('return_receives', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('return_receive_details', 'platform_type'))
        {
            Schema::table('return_receive_details', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('damaged_reason');
            });
        }
        if (!Schema::hasColumn('sales_returns', 'platform_type'))
        {
            Schema::table('sales_returns', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('shipped_id');
            });
        }
        if (!Schema::hasColumn('sales_return_details', 'platform_type'))
        {
            Schema::table('sales_return_details', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('target_warehouse_id');
            });
        }
        if (!Schema::hasColumn('shipments', 'platform_type'))
        {
            Schema::table('shipments', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('stocks', 'platform_type'))
        {
            Schema::table('stocks', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }
        if (!Schema::hasColumn('tax_group_details', 'platform_type'))
        {
            Schema::table('tax_group_details', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('tax_id');
            });
        }
        if (!Schema::hasColumn('users', 'platform_type'))
        {
            Schema::table('users', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('synchronized_date');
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
        if (Schema::hasColumn('backorder_dropship', 'platform_type')) {
            Schema::table('backorder_dropship', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('bill_payment_records', 'platform_type')) {
            Schema::table('bill_payment_records', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('bill_receive', 'platform_type')) {
            Schema::table('bill_receive', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('contact_addresses', 'platform_type')) {
            Schema::table('contact_addresses', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('contact_custom_fields', 'platform_type')) {
            Schema::table('contact_custom_fields', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('contact_persons', 'platform_type')) {
            Schema::table('contact_persons', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('contact_preference_custom_fields', 'platform_type')) {
            Schema::table('contact_preference_custom_fields', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('contact_types', 'platform_type')) {
            Schema::table('contact_types', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('credit_notes', 'platform_type')) {
            Schema::table('credit_notes', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('credit_note_details', 'platform_type')) {
            Schema::table('credit_note_details', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('credit_refunds', 'platform_type')) {
            Schema::table('credit_refunds', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('credit_utilize', 'platform_type')) {
            Schema::table('credit_utilize', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('default_user_organizations', 'platform_type')) {
            Schema::table('default_user_organizations', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('delivery_methods', 'platform_type')) {
            Schema::table('delivery_methods', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('estimates', 'platform_type')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('expenses', 'platform_type')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('expense_categories', 'platform_type')) {
            Schema::table('expense_categories', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('expense_details', 'platform_type')) {
            Schema::table('expense_details', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('expense_types', 'platform_type')) {
            Schema::table('expense_types', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('invites', 'platform_type')) {
            Schema::table('invites', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('invoice_payment_records', 'platform_type')) {
            Schema::table('invoice_payment_records', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('item_adjustments', 'platform_type')) {
            Schema::table('item_adjustments', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('item_adjustment_details', 'platform_type')) {
            Schema::table('item_adjustment_details', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('item_group_tax', 'platform_type')) {
            Schema::table('item_group_tax', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('item_primary_images', 'platform_type')) {
            Schema::table('item_primary_images', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('item_units', 'platform_type')) {
            Schema::table('item_units', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('last_sku_records', 'platform_type')) {
            Schema::table('last_sku_records', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('number_preferences', 'platform_type')) {
            Schema::table('number_preferences', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('organizations', 'platform_type')) {
            Schema::table('organizations', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('organization_user', 'platform_type')) {
            Schema::table('organization_user', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('packages', 'platform_type')) {
            Schema::table('packages', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('package_item_details', 'platform_type')) {
            Schema::table('package_item_details', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('package_plans', 'platform_type')) {
            Schema::table('package_plans', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('receives', 'platform_type')) {
            Schema::table('receives', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('receive_item_details', 'platform_type')) {
            Schema::table('receive_item_details', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('refunds', 'platform_type')) {
            Schema::table('refunds', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('return_receives', 'platform_type')) {
            Schema::table('return_receives', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('return_receive_details', 'platform_type')) {
            Schema::table('return_receive_details', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('sales_returns', 'platform_type')) {
            Schema::table('sales_returns', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('sales_return_details', 'platform_type')) {
            Schema::table('sales_return_details', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('shipments', 'platform_type')) {
            Schema::table('shipments', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('stocks', 'platform_type')) {
            Schema::table('stocks', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('tax_group_details', 'platform_type')) {
            Schema::table('tax_group_details', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('users', 'platform_type')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }
       
    }
}
