<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddMappedAccountStatusColumnInOrganizationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('organizations', 'mapped_account_status')) {
            Schema::table('organizations', function (Blueprint $table) {
                $table->boolean('mapped_account_status')->unsigned()->default(false)->after('owner_id');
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
        if (Schema::hasColumn('organizations', 'mapped_account_status')) {
            Schema::table('organizations', function (Blueprint $table) {
                $table->dropColumn('mapped_account_status');
            });
        }
    }
}
