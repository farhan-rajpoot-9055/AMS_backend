<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTransactionDateColumnInJournalEntriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('journal_entries', 'transaction_date')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                $table->timestamp('transaction_date')->nullable()->after('created_by');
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
        if (Schema::hasColumn('journal_entries', 'transaction_date')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                $table->dropColumn('transaction_date');
            });
        }


    }
}
