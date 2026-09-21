<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumnReportIdPaidIdTagIdCurrencyIdItemizeInExpensesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (!Schema::hasColumns('expenses',['currency_id','report_id','tag_id','paid_id','itemize'])) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->integer('currency_id')->unsigned()->after('tax_inclusive');
                $table->foreign('currency_id')->references('id')->on('currencies');
                $table->integer('report_id')->unsigned()->after('currency_id')->nullable();
                $table->integer('tag_id')->unsigned()->after('report_id')->nullable();
                $table->foreign('tag_id')->references('id')->on('tags');
                $table->integer('paid_id')->after('tag_id')->nullable();
                $table->boolean('itemize')->after('paid_id')->default(0);
            });
        }
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::disableForeignKeyConstraints();
        if (Schema::hasColumns('expenses',['currency_id','report_id','tag_id','paid_id','itemize'])) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropConstrainedForeignId('currency_id');
                $table->dropConstrainedForeignId('report_id');
                $table->dropConstrainedForeignId('tag_id');
                $table->dropConstrainedForeignId('paid_id');
                $table->dropColumn('itemize');
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
