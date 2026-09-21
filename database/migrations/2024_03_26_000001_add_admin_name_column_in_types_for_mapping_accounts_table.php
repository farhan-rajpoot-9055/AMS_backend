<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAdminNameColumnInTypesForMappingAccountsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (!Schema::hasColumn('types_for_mapping_accounts','admin_name')) {
            Schema::table('types_for_mapping_accounts', function (Blueprint $table) {
                $table->string('admin_name')->nullable()->after('name');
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
        if (Schema::hasColumn('types_for_mapping_accounts','admin_name')) {
            Schema::table('types_for_mapping_accounts', function (Blueprint $table) {
                $table->dropColumn('admin_name');
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
