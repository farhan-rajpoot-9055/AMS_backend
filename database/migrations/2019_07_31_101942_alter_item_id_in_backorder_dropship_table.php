<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlterItemIdInBackorderDropshipTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('backorder_dropship', function (Blueprint $table) {
            $table->foreign('item_id')->references('id')->on('items');
            DB::statement('ALTER TABLE backorder_dropship Modify item_id INT UNSIGNED NOT NULL');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('backorder_dropship', function (Blueprint $table) {
            $table->dropForeign(['item_id']);
            DB::statement('ALTER TABLE backorder_dropship Modify item_id INT UNSIGNED DEFAULT NULL');
        });
    }
}
