<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumnsFieldsRecurringBillsInBillsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumns('bills',['profile_name','start_date','end_date','repeat_duration',
            'next_recurring_bills_date','recurring_bills','original_bills_id','recurring_status'])) {
            Schema::table('bills', function (Blueprint $table) {
                $table->string('profile_name')->nullable()->after('organization_id');
                $table->date('start_date')->nullable()->after('profile_name');
                $table->date('end_date')->nullable()->after('start_date');
                $table->string('repeat_duration', 30)->nullable()->after('end_date');
                $table->date('next_recurring_bills_date')->nullable()->after('repeat_duration');
                $table->boolean('recurring_bills')->default(0)->after('next_recurring_bills_date');
                $table->integer('original_bills_id')->nullable()->after('recurring_bills');
                $table->string('recurring_status')->nullable()->after('original_bills_id');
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
        if (config('app.ims_books_shared_db') == false) {
            Schema::table('bills', function (Blueprint $table) {
                $table->dropColumn('profile_name');
                $table->dropColumn('start_date');
                $table->dropColumn('end_date');
                $table->dropColumn('repeat_duration');
                $table->dropColumn('next_recurring_bills_date');
                $table->dropColumn('recurring_bills');
                $table->dropColumn('original_bills_id');
                $table->dropColumn('recurring_status');
            });
        }
    }
}
