<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddSortOrderColumnSIQ5005 extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
//       Schema::table('package_item_details', function (Blueprint $table) {
//           $table->integer('sort_order')->default(0)->after('extra_description');
//       });

//       Schema::table('sales_return_details', function (Blueprint $table) {
//           $table->integer('sort_order')->default(0)->after('status');
//       });
        Schema::table('credit_note_details', function (Blueprint $table) {
            $table->integer('sort_order')->default(0)->after('status');
        });
//       Schema::table('return_receive_details', function (Blueprint $table) {
//           $table->integer('sort_order')->default(0)->after('status');
//       });
//        Schema::table('package_item_details', function (Blueprint $table) {
//            $table->integer('sort_order')->default(0)->after('status');
//        });
//        Schema::table('package_item_details', function (Blueprint $table) {
//            $table->integer('sort_order')->default(0)->after('status');
//        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
//       Schema::table('package_item_details', function (Blueprint $table) {
//           $table->dropColumn('sort_order');
//       });

//       Schema::table('sales_return_details', function (Blueprint $table) {
//           $table->dropColumn('sort_order');
//       });
        Schema::table('credit_note_details', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
//       Schema::table('return_receive_details', function (Blueprint $table) {
//           $table->dropColumn('sort_order');
//       });
//        Schema::table('package_item_details', function (Blueprint $table) {
//            $table->dropColumn('sort_order');
//        });
//        Schema::table('package_item_details', function (Blueprint $table) {
//            $table->dropColumn('sort_order');
//        });
    }
}
