<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDepartmentManagerAndCreatedbyIdsToAdminUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('admin_users', function (Blueprint $table) {
            $table->integer('admin_department_id')->default(1)->after('admin_role_id');
            $table->integer('manager_id')->default(0)->after('admin_department_id');
            $table->integer('created_by')->default(0)->after('manager_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('admin_users', function (Blueprint $table) {
            $table->dropColumn('admin_department_id');
            $table->dropColumn('manager_id');
            $table->dropColumn('created_by');
        });
    }
}
