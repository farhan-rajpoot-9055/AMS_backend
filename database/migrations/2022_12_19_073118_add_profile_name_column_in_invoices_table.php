<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddProfileNameColumnInInvoicesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('profile_name')->nullable()->after('organization_id');
            $table->date('start_date')->nullable()->after('profile_name');
            $table->date('end_date')->nullable()->after('start_date');
            $table->string('repeat_duration',30)->nullable()->after('end_date');
            $table->date('next_recurring_inv_date')->nullable()->after('repeat_duration');
            $table->boolean('recurring_invoice')->default(0)->after('next_recurring_inv_date');
            $table->integer('original_invoice_id')->after('recurring_invoice')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('profile_name');
            $table->dropColumn('start_date');
            $table->dropColumn('end_date');
            $table->dropColumn('repeat_duration');
            $table->dropColumn('next_recurring_inv_date');
            $table->dropColumn('recurring_invoice');
            $table->dropColumn('original_invoice_id');
        });
    }
}
