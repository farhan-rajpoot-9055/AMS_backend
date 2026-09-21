<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBooksRemoveTypeColumnInRolesTable extends Migration
{

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if(config('app.ims_books_shared_db') == false) {
            Schema::table('roles', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }
}
