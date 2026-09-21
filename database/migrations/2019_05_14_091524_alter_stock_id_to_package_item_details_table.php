<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterStockIdToPackageItemDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('package_item_details', function (Blueprint $table) {
            $table->dropForeign(['stock_id']);
            $table->integer('stock_id')->nullable()->unsigned()->change();
            $table->foreign('stock_id')
                ->references('id')
                ->on('stocks');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::disableForeignKeyConstraints();
        Schema::table('package_item_details', function (Blueprint $table) {
            $table->dropForeign(['stock_id']);
            $table->integer('stock_id')->nullable(false)->unsigned()->change();
            $table->foreign('stock_id')
                ->references('id')
                ->on('stocks');
        });
        Schema::enableForeignKeyConstraints();
    }
}
