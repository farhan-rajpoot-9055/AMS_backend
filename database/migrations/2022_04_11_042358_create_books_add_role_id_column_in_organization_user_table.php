<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBooksAddRoleIdColumnInOrganizationUserTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumns('organization_user',['manager_id','department_id'])) {
            Schema::table('organization_user', function (Blueprint $table) {
                $table->integer('manager_id')->default(0)->after('organization_id');
                $table->integer('department_id')->default(0)->after('organization_id');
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
        Schema::table('organization_user', function (Blueprint $table) {
            $table->dropColumn('department_id');
            $table->dropColumn('manager_id');
        });
    }
}
