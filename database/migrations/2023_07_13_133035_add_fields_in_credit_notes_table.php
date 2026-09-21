<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFieldsInCreditNotesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('credit_notes', function (Blueprint $table) {
            if (!Schema::hasColumn('credit_notes', 'reference')) {
                $table->string('reference')->after('status')->nullable();;
            }
            if (!Schema::hasColumn('customer_note', 'reference')) {
                $table->longText('customer_note')->nullable()->after('reference');
            }
            if (!Schema::hasColumn('terms_and_condition', 'reference')) {
                $table->longText('terms_and_condition')->nullable()->after('customer_note');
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
        if (Schema::hasColumn('credit_notes', 'reference')) {
            Schema::table('credit_notes', function (Blueprint $table) {
                $table->dropColumn('reference');
            });
        }
         if (Schema::hasColumn('credit_notes', 'customer_note')) {
            Schema::table('credit_notes', function (Blueprint $table) {
                $table->dropColumn('customer_note');
            });
        }
         if (Schema::hasColumn('credit_notes', 'terms_and_condition')) {
            Schema::table('credit_notes', function (Blueprint $table) {
                $table->dropColumn('terms_and_condition');
            });
        }
    }
}
