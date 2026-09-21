<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAdminSubmoduleIdToAdminRolesPermissionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('admin_roles_permissions', function (Blueprint $table) {
            $table->integer('admin_submodule_id')->default(1)->after('admin_permission_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('admin_roles_permissions', function (Blueprint $table) {
            $table->dropColumn('admin_submodule_id');
        });
    }
}
