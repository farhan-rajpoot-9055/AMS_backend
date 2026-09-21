<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSortOrderColumnInDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('package_item_details','sort_order')) {
            Schema::table('package_item_details', function (Blueprint $table) {
                $table->integer('sort_order')->default(0)->after('extra_description');
            });
        }

        if (!Schema::hasColumn('sales_return_details','sort_order')) {
            Schema::table('sales_return_details', function (Blueprint $table) {
                $table->integer('sort_order')->default(0)->after('status');
            });
        }
        if (!Schema::hasColumn('return_receive_details','sort_order')) {
            Schema::table('return_receive_details', function (Blueprint $table) {
                $table->integer('sort_order')->default(0)->after('status');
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
        Schema::table('package_item_details', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });

        Schema::table('sales_return_details', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });

        Schema::table('return_receive_details', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
}
