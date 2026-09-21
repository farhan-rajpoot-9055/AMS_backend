<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOrganizationAccountsMappingPivotTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('organization_accounts_mapping_pivot', function (Blueprint $table) {
            $table->id();
            $table->integer('category_id')->nullable();
            $table->integer('type_id')->nullable();
            $table->integer('subtype_id')->nullable();
            $table->integer('admin_account_id')->nullable();
            $table->integer('account_id')->nullable();
            $table->integer('organization_id')->nullable();
            $table->integer('mapping_account_id')->nullable();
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
        Schema::dropIfExists('organization_accounts_mapping_pivot');
    }
}
