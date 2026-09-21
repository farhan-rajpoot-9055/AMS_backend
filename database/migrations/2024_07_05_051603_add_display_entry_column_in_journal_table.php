<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDisplayEntryColumnInJournalTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('journal', 'display_entry')) {
            Schema::table('journal', function (Blueprint $table) {
                $table->boolean('display_entry')->default(true)->after('transaction_date');
            });
        }
       
        if (!Schema::hasColumn('journal_entries', 'display_entry')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                $table->boolean('display_entry')->default(true)->after('transaction_date');
            });
        }
        
        if (!Schema::hasColumn('journal_details', 'display_entry')) {
            Schema::table('journal_details', function (Blueprint $table) {
                $table->boolean('display_entry')->default(true)->after('transaction_date');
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
        if (Schema::hasColumn('journal', 'display_entry')) {
            Schema::table('journal', function (Blueprint $table) {
                $table->dropColumn('display_entry');
            });
        }
        if (Schema::hasColumn('journal_entries', 'display_entry')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                $table->dropColumn('display_entry');
            });
        }
        if (Schema::hasColumn('journal_details', 'display_entry')) {
            Schema::table('journal_details', function (Blueprint $table) {
                $table->dropColumn('display_entry');
            });
        }
    }
}
