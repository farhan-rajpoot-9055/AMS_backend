<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTaxGroupIdInItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('items','tax_group_id')) {
            Schema::table('items', function (Blueprint $table) {
                $table->integer('tax_group_id')->unsigned()->nullable()->after('tax_id');
                $table->foreign('tax_group_id')->references('id')->on('tax_group');
            });
        }
        
        if (!Schema::hasColumn('bill_item_details','tax_group_id')) {
            Schema::table('bill_item_details', function (Blueprint $table) {
                $table->integer('tax_group_id')->unsigned()->nullable()->after('tax_id');
                $table->foreign('tax_group_id')->references('id')->on('tax_group');
            });
        }
       
        if (!Schema::hasColumn('item_groups','tax_group_id')) {
            Schema::table('item_groups', function (Blueprint $table) {
                $table->integer('tax_group_id')->unsigned()->nullable()->after('tax_id');
                $table->foreign('tax_group_id')->references('id')->on('tax_group');
            });
        }
        
        if (!Schema::hasColumn('estimate_item_details','tax_group_id')) {
            Schema::table('estimate_item_details', function (Blueprint $table) {
                $table->integer('tax_group_id')->unsigned()->nullable()->after('tax_id');
                $table->foreign('tax_group_id')->references('id')->on('tax_group');
            });
        }
        
        if (!Schema::hasColumn('purchase_order_item_details','tax_group_id')) {
            Schema::table('purchase_order_item_details', function (Blueprint $table) {
                $table->integer('tax_group_id')->unsigned()->nullable()->after('tax_id');
                $table->foreign('tax_group_id')->references('id')->on('tax_group');
            });
        }
       
        if (!Schema::hasColumn('sales_order_item_details','tax_group_id')) {
            Schema::table('sales_order_item_details', function (Blueprint $table) {
                $table->integer('tax_group_id')->unsigned()->nullable()->after('tax_id');
                $table->foreign('tax_group_id')->references('id')->on('tax_group');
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
        Schema::table('items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tax_group_id');
        });
        
        Schema::table('bill_item_details', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tax_group_id');
        });

        Schema::table('item_groups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tax_group_id');
        });

        Schema::table('estimate_item_details', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tax_group_id');
        });

        Schema::table('purchase_order_item_details', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tax_group_id');
        });

        Schema::table('sales_order_item_details', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tax_group_id');
        });
    }
}
