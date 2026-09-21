<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSortByColumnInJournalEntriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('journal_entries', 'sort_by')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                $table->integer('sort_by')->nullable()->after('currency_id');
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
        if (Schema::hasColumn('journal_entries', 'sort_by')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                $table->dropColumn('sort_by');
            });
        }
    }
}
