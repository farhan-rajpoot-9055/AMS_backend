<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTypesForMappingAccountsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('types_for_mapping_accounts')) {
            Schema::create('types_for_mapping_accounts', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');
                $table->string('slug')->nullable();
                $table->string('type')->nullable();
                $table->integer('drop_building_category_id')->nullable();
                $table->integer('drop_building_type_id')->nullable();
                $table->integer('drop_building_subtype_id')->nullable();
                $table->boolean('is_active')->default(1);
                $table->boolean('for_organization')->default(0);
                $table->integer('created_by')->nullable();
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
        Schema::dropIfExists('types_for_mapping_accounts');
    }
}
