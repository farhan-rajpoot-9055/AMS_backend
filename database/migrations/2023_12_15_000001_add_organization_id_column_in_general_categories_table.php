<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOrganizationIdColumnInGeneralCategoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (!Schema::hasColumn('general_categories','organization_id')) {
            Schema::table('general_categories', function (Blueprint $table) {
                $table->integer('organization_id')->unsigned()->nullable()->after('slug');
                $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
            });
        }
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
        if (Schema::hasColumn('general_categories','organization_id')) {
            Schema::table('general_categories', function (Blueprint $table) {
                $table->dropConstrainedForeignId('organization_id');
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
