<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTransactionTypeColumnInJournalTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('journal', 'transaction_type')) {
            Schema::table('journal', function (Blueprint $table) {
                $table->string('transaction_type')->nullable()->after('journal_type');
            });
        }
        if (!Schema::hasColumn('journal', 'added_by')) {
            Schema::table('journal', function (Blueprint $table) {
                $table->string('added_by')->nullable()->after('created_by');
            });
        }
        if (!Schema::hasColumn('journal', 'transaction_date')) {
            Schema::table('journal', function (Blueprint $table) {
                $table->string('transaction_date')->nullable()->after('added_by');
            });
        }
        if (!Schema::hasColumn('journal', 'contact_id')) {
            Schema::table('journal', function (Blueprint $table) {
                $table->integer('contact_id')->unsigned()->nullable()->after('subject_id');
                $table->foreign('contact_id')->references('id')->on('contacts');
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
        if (Schema::hasColumn('journal', 'transaction_type')) {
            Schema::table('journal', function (Blueprint $table) {
                $table->dropColumn('transaction_type');
            });
        }
        if (Schema::hasColumn('journal', 'added_by')) {
            Schema::table('journal', function (Blueprint $table) {
                $table->dropColumn('added_by');
            });
        }
        if (Schema::hasColumn('journal', 'transaction_date')) {
            Schema::table('journal', function (Blueprint $table) {
                $table->dropColumn('transaction_date');
            });
        }
        if (Schema::hasColumn('journal', 'contact_id')) {
            Schema::table('journal', function (Blueprint $table) {
                $table->dropForeign(['contact_id']);
                $table->dropColumn('contact_id');
            });
        }


    }
}
