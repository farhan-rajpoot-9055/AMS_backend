<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReturnTypeColumnInCreditNoteDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('credit_note_details', function (Blueprint $table) {
            if (!Schema::hasColumn('credit_note_details', 'return_type')) {
                $table->boolean('return_type')->after('status')->nullable();;
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {

        if (Schema::hasColumn('credit_note_details', 'return_type')) {
            Schema::table('credit_note_details', function (Blueprint $table) {
                $table->dropColumn('return_type');
            });
        }
    }
}
