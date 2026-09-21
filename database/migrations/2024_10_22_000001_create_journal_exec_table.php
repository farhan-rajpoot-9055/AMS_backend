<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use App\Models\User;

class CreateJournalExecTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        /*if (!Schema::hasTable('journal_exec')) {
            Schema::create('journal_exec', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('subject_id');
                $table->string('model', 50);
                $table->integer('organization_id');
                $table->integer('created_by');
                $table->timestamps();
            });
        }*/

        if (!Schema::hasColumn('invoices','journal_exec')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->boolean('journal_exec')->default(1);
            });
        }

        if (!Schema::hasColumn('bills','journal_exec')) {
            Schema::table('bills', function (Blueprint $table) {
                $table->boolean('journal_exec')->default(1);
            });
        }

        if (!Schema::hasColumn('credit_notes','journal_exec')) {
            Schema::table('credit_notes', function (Blueprint $table) {
                $table->boolean('journal_exec')->default(1);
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
        Schema::disableForeignKeyConstraints();

        //Schema::dropIfExists('journal_exec');

        if (Schema::hasColumn('invoices','journal_exec')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropColumn('journal_exec')->default(1);
            });
        }

        if (Schema::hasColumn('bills','journal_exec')) {
            Schema::table('bills', function (Blueprint $table) {
                $table->dropColumn('journal_exec')->default(1);
            });
        }

        if (Schema::hasColumn('credit_notes','journal_exec')) {
            Schema::table('credit_notes', function (Blueprint $table) {
                $table->dropColumn('journal_exec')->default(1);
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
