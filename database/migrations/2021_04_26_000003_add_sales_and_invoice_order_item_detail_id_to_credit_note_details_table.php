<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddSalesAndInvoiceOrderItemDetailIdToCreditNoteDetailsTable extends Migration
{
  /**
   * Run the migrations.
   *
   * @return void
   */
  public function up()
  {
    Schema::table('credit_note_details', function (Blueprint $table) {
      $table->integer('invoice_item_details_id')->unsigned()->nullable()->after('invoice_id');
      $table->foreign('invoice_item_details_id')->references('id')->on('invoice_item_details');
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
    Schema::table('credit_note_details', function (Blueprint $table) {
      $table->dropForeign(['sales_order_item_detail_id']);
      $table->dropColumn('sales_order_item_detail_id');
      $table->dropForeign(['invoice_item_details_id']);
      $table->dropColumn('invoice_item_details_id');
    });
  }
}
