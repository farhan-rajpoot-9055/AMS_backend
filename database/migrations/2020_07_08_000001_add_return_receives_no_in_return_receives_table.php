<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddReturnReceivesNoInReturnReceivesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('return_receives', function (Blueprint $table) {
            $table->string('return_receives_no')->nullable()->after('sales_return_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('return_receives', function (Blueprint $table) {
            $table->dropColumn('return_receives_no');
        });
    }
}
