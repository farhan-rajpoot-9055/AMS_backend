<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateExpensesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->increments('id');

                $table->date('date');
                $table->string('merchant')->nullable();
                $table->string('total_amount');
                $table->string('ref_number')->nullable();

                $table->boolean('claim_reimbursement')->default(1);
                $table->boolean('tax_inclusive')->default(1);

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
        Schema::dropIfExists('expenses');
        Schema::enableForeignKeyConstraints();
    }
}
