<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropTagIdColumnFromExpensesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (Schema::hasColumn('expenses', 'tag_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropConstrainedForeignId('tag_id');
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
        if (!Schema::hasColumn('expenses', 'tag_id')){
            Schema::table('expenses', function (Blueprint $table) {
                $table->integer('tag_id')->unsigned()->after('report_id')->nullable();
                $table->foreign('tag_id')->references('id')->on('tags');
            });
        }
        Schema::enableForeignKeyConstraints();
    }
}
