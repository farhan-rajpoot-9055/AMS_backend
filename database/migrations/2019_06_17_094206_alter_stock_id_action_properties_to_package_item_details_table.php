<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterStockIdActionPropertiesToPackageItemDetailsTable extends Migration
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
            $table->foreign('stock_id')
                ->references('id')
                ->on('stocks')
                ->onDelete('set null')
                ->onUpdate('set null');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('package_item_details', function (Blueprint $table) {
            $table->dropForeign(['stock_id']);
            $table->foreign('stock_id')
                ->references('id')
                ->on('stocks')
                ->onDelete('restrict')
                ->onUpdate('restrict')
                ->change();
            ;
        });
    }
}
