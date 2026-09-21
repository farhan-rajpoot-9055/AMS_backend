<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddAdminAclFieldsInUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('users','user_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('user_active')->default("enabled")->after('phone');
                $table->integer('package_id')->unsigned()->nullable()->after('user_active');
                $table->dateTime('expiry_date')->nullable()->after('package_id');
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
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('user_active');
            $table->dropColumn('package_id');
            $table->dropColumn('expiry_date');
        });
    }
}
