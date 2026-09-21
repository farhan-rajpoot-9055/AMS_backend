<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddDirectTaxFieldsToItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('items', 'tax_per_measurement')) {
            Schema::table('items', function (Blueprint $table) {
                $table->boolean('tax_per_measurement')->after('available_for_sale_stock')->default(false);
            });
        }
        if (!Schema::hasColumn('items', 'pack_quantity')) {
            Schema::table('items', function (Blueprint $table) {
                $table->integer('pack_quantity')->after('tax_per_measurement')->nullable();
            });
        }
        if (!Schema::hasColumn('items', 'volume_per_piece')) {
            Schema::table('items', function (Blueprint $table) {
                $table->double('volume_per_piece')->after('pack_quantity')->nullable();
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
        if (Schema::hasColumn('items', 'tax_per_measurement')) {
            Schema::table('items', function (Blueprint $table) {
                $table->dropColumn('tax_per_measurement');
            });
        }
        if (Schema::hasColumn('items', 'pack_quantity')) {
            Schema::table('items', function (Blueprint $table) {
                $table->dropColumn('pack_quantity');
            });
        }
        if (Schema::hasColumn('items', 'volume_per_piece')) {
            Schema::table('items', function (Blueprint $table) {
                $table->dropColumn('volume_per_piece');
            });
        }
    }
}
