<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOldAccountsMappingPivotTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('old_accounts_mapping_pivot', function (Blueprint $table) {
            $table->id();
            $table->string('admin_account_title')->nullable();
            $table->integer('admin_account_id')->nullable();
            $table->string('old_account_title')->nullable();
            $table->integer('created_by')->nullable();
            $table->timestamps();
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
        Schema::dropIfExists('old_accounts_mapping_pivot');
    }
}
