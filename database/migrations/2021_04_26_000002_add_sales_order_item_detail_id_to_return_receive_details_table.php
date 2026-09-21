<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddSalesOrderItemDetailIdToReturnReceiveDetailsTable extends Migration
{
  /**
   * Run the migrations.
   *
   * @return void
   */
  public function up()
  {
    Schema::table('return_receive_details', function (Blueprint $table) {
      $table->integer('sales_order_item_detail_id')->unsigned()->nullable()->after('sale_order_id');
      $table->foreign('sales_order_item_detail_id')->references('id')->on('sales_order_item_details');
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
      $table->dropForeign(['sales_order_item_detail_id']);
      $table->dropColumn('sales_order_item_detail_id');
    });
  }
}
