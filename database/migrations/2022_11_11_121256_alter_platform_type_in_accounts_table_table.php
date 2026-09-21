<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterPlatformTypeInAccountsTableTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->string('platform_type')->default(config('app.jsonIms'))->change();
            
        });
    
   
        Schema::table('account_groups', function (Blueprint $table) {
            $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('advance_payments', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('backorder_dropship', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('bills', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('bill_item_details', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('bill_payment_records', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('bill_receive', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('contacts', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('contact_addresses', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    

   
        Schema::table('contact_custom_fields', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('contact_persons', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('contact_preference_custom_fields', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
   
        Schema::table('credit_notes', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('credit_note_details', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('credit_refunds', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('credit_utilize', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('currencies', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('default_user_organizations', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('delivery_methods', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('estimates', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('estimate_item_details', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('expenses', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('expense_categories', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('expense_details', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('expense_types', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
       
        Schema::table('general_modules', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('invites', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
        Schema::table('invoices', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
        Schema::table('invoice_item_details', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('invoice_payment_records', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
        Schema::table('invoice_terms', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    

        Schema::table('items', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
   
        Schema::table('item_adjustments', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('item_adjustment_details', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
        
        Schema::table('item_group_tax', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('item_primary_images', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });        
   
        Schema::table('item_units', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
   
        Schema::table('last_sku_records', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
       
        Schema::table('modules_permissions', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
   
        Schema::table('number_preferences', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
           
        Schema::table('organizations', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
           $table->string('created_by_platform')->default(config('app.jsonIms'))->change();
        });     
   
        Schema::table('organization_user', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });       
   
        Schema::table('packages', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });        
   
        Schema::table('package_item_details', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });        
   
        Schema::table('package_plans', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });

        Schema::table('purchase_order_item_details', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });        
   
        Schema::table('receives', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });        
   
        Schema::table('receive_item_details', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });        
   
        Schema::table('refunds', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });    
   
        Schema::table('return_receives', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });        
   
        Schema::table('return_receive_details', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
        Schema::table('roles', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });        
   
        Schema::table('sales_orders', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });

        Schema::table('sales_order_item_details', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });

        Schema::table('sales_returns', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });        
   
        Schema::table('sales_return_details', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });        
   
        Schema::table('shipments', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });        
   
        Schema::table('stocks', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
   
        Schema::table('taxes', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });

        Schema::table('tax_group_details', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    
   
        Schema::table('users', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });

        Schema::table('warehouses', function (Blueprint $table) {
           $table->string('platform_type')->default(config('app.jsonIms'))->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        
    }
}
