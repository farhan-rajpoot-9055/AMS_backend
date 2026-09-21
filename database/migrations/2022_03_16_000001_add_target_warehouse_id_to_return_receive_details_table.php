<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddTargetWarehouseIdToReturnReceiveDetailsTable extends Migration
{
  /**
   * Run the migrations.
   *
   * @return void
   */
  public function up()
  {
    Schema::table('return_receive_details', function (Blueprint $table) {
      $table->integer('target_warehouse_id')->unsigned()->nullable()->after('warehouse_id');
    });
  }

  /**
   * Reverse the migrations.
   *
   * @return void
   */
  public function down()
  {
    Schema::table('return_receive_details', function (Blueprint $table) {
      $table->dropColumn('target_warehouse_id');
    });
  }
}
