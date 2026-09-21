<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCreditNoteConsumedQuantityColumnInJournalDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('journal_details', 'credit_note_consumed_quantity')) {
            Schema::table('journal_details', function (Blueprint $table) {
                $table->integer('credit_note_consumed_quantity')->unsigned()->default(0)->after('consumed_quantity');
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
        if (Schema::hasColumn('journal_details', 'credit_note_consumed_quantity')) {
            Schema::table('journal_details', function (Blueprint $table) {
                $table->dropColumn('credit_note_consumed_quantity');
            });
        }
    }
}
