<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBooksAddAdditonalColumnInRolesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('platform_type')->nullable()->after('organization_id');
            DB::statement("ALTER TABLE roles CHANGE COLUMN type type ENUM('super admin', 'sales', 'admin', 'user')");
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('platform_type');
            DB::statement("ALTER TABLE roles CHANGE COLUMN type type ENUM('super admin', 'sales', 'admin', 'user')");


        });
    }
}
