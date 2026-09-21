<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIsDisabledForOrganizationColumnInTypesForMappingAccountsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (!Schema::hasColumn('types_for_mapping_accounts','disabled_for_organization')) {
            Schema::table('types_for_mapping_accounts', function (Blueprint $table) {
                $table->boolean('disabled_for_organization')->default(0)->after('for_organization');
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
        if (Schema::hasColumn('types_for_mapping_accounts','disabled_for_organization')) {
            Schema::table('types_for_mapping_accounts', function (Blueprint $table) {
                $table->dropColumn('disabled_for_organization');
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
