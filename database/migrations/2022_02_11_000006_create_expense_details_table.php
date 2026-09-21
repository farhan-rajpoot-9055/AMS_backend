<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateExpenseDetailsTable extends Migration
{
  /**
   * Run the migrations.
   *
   * @return void
   */
  public function up()
  {
      if (!Schema::hasTable('expense_details')) {
          Schema::create('expense_details', function (Blueprint $table) {
              $table->increments('id');

              $table->integer('expense_id')->unsigned()->nullable();
              $table->foreign('expense_id')->references('id')->on('expenses');

              $table->date('date');
              $table->integer('category_id')->unsigned();
              $table->foreign('category_id')->references('id')->on('expense_categories');
              $table->longText('description')->nullable();
              $table->string('amount');

              $table->integer('tax_id')->unsigned()->nullable();
              $table->foreign('tax_id')->references('id')->on('taxes');

              $table->boolean('tax_inclusive')->default(1);
              $table->string('tax_value')->nullable();
              $table->string('tax_type')->nullable();
              $table->string('tax_amount')->nullable();

              $table->boolean('distance_odometer')->default(0);
              $table->string('start_reading')->nullable();
              $table->string('end_reading')->nullable();
              $table->string('distance')->nullable();

              $table->boolean('is_active')->default(1);
              $table->integer('sortorder')->default(0);

              $table->integer('created_by')->unsigned()->nullable();
              $table->foreign('created_by')->references('id')->on('users');

              $table->integer('organization_id')->unsigned()->nullable();
              $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');

              $table->timestamps();
              $table->softDeletes();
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
      Schema::disableForeignKeyConstraints();
      Schema::dropIfExists('expense_details');
      Schema::enableForeignKeyConstraints();
  }
}
