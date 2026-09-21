<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropItemGroupsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // if (!Schema::hasTable('item_groups')) {
        //     Schema::table('item_groups', function (Blueprint $table) {

        //         $table->dropForeign('item_groups_purchase_account_id_foreign');
        //         $table->dropColumn('purchase_account_id');
        //         $table->dropForeign('item_groups_sales_account_id_foreign');
        //         $table->dropColumn('sales_account_id');
        //         $table->dropForeign('item_groups_tax_id_foreign');
        //         $table->dropColumn('tax_id');
        //         $table->dropForeign('item_groups_created_by_foreign');
        //         $table->dropColumn('created_by');
        //         $table->dropForeign('item_groups_organization_id_foreign');
        //         $table->dropColumn('organization_id');
        //     });
        // }
        // if (!Schema::hasTable('item_group_attributes')) {
        //     Schema::table('item_group_attributes', function (Blueprint $table) {
        //         $table->dropForeign('item_group_attributes_item_group_id_foreign');
        //         $table->dropColumn('item_group_id');
        //         $table->dropForeign('item_group_attributes_organization_id_foreign');
        //         $table->dropColumn('organization_id');

        //     });
        // }
        // // disabled foreign key in sql
        // Schema::disableForeignKeyConstraints();
        // // drop the table
        // Schema::dropIfExists('item_groups');
        // // enable foreign key in sql
        // Schema::enableForeignKeyConstraints();
        // // drop the table
        // Schema::dropIfExists('item_group_attributes');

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

