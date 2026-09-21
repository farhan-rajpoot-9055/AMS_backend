<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBooksTaxGroupDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tax_group_details', function (Blueprint $table) {
            $table->id();
            $table->integer('tax_group_id')->unsigned();
            $table->foreign('tax_group_id')
                ->references('id')
                ->on('tax_group');
            $table->integer('tax_id')->unsigned();
            $table->foreign('tax_id')
                ->references('id')
                ->on('taxes');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tax_group_details');
    }
}
