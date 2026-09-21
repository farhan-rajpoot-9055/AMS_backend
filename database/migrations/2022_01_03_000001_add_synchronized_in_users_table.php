<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddSynchronizedInUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('users','synchronized')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('synchronized')->default(0)->after('remember_token');
                $table->timestamp('synchronized_date')->nullable()->after('synchronized');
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
            $table->dropColumn('synchronized');
            $table->dropColumn('synchronized_date');
        });
    }
}
