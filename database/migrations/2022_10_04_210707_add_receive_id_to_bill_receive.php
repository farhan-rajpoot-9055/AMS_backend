<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReceiveIdToBillReceive extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('bill_receive', 'receive_id'))
        {
        Schema::table('bill_receive', function (Blueprint $table) {
            $table->integer('receive_id')->unsigned()->nullable()->after('bill_id');
            $table->foreign('receive_id')->references('id')->on('receives');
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
        Schema::table('bill_receive', function (Blueprint $table) {
            $table->dropForeign(['receive_id']);
            $table->dropColumn('receive_id');
            
        });
    }
}
