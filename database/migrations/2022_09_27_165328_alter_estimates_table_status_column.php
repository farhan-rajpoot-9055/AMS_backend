<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterEstimatesTableStatusColumn extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('estimates', function (Blueprint $table) {
            $table->dropColumn('status');
            
        });
       Schema::table('estimates', function (Blueprint $table) {
             
            $table->enum("status",['cancelled','closed','confirmed','draft','onhold','void','sent','accepted','invoiced','expired'])->default("draft")->after('estimate_no');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
}
