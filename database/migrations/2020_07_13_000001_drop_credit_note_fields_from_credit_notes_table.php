<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class DropCreditNoteFieldsFromCreditNotesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('credit_notes', function (Blueprint $table) {
            $table->dropColumn('credits');
            $table->dropColumn('adjustment');
            $table->dropColumn('adjustement_criteria');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('credit_notes', function (Blueprint $table) {
            $table->string('adjustement_criteria')->default("amount");
            $table->integer('adjustment')->default(0);
            $table->integer('credits');
        });
    }
}
