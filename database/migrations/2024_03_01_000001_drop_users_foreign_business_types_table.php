<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropUsersForeignBusinessTypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        Schema::table('business_types', function (Blueprint $table) {
            //$table->dropForeign(['created_by']);
            $table->renameColumn('deletable', 'is_deleteable');
            if(!Schema::hasColumn('business_types','organization_id')) {
                $table->integer('organization_id')->nullable()->after('platform_type');
            }
        });
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::disableForeignKeyConstraints();
        Schema::table('business_types', function (Blueprint $table) {
            // $table->foreign('created_by')->references('id')->on('users');
            $table->renameColumn('is_deleteable', 'deletable');
            $table->dropColumn('organization_id');
        });
        Schema::enableForeignKeyConstraints();
    }
}
