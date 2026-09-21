<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumnsInJournalEntriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->string('module_type')->nullable()->after('journal_id');
            $table->string('transaction_type')->nullable()->after('module_type');
        });

        Schema::table('journal_details', function (Blueprint $table) {
            $table->string('transaction_type')->nullable()->after('module_type');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropColumn('module_type');
            $table->dropColumn('transaction_type');
        });

        Schema::table('journal_details', function (Blueprint $table) {
            if (Schema::hasColumn('journal_details', 'transaction_type')) {
                $table->dropColumn('transaction_type');
            }
        });
    }
}
