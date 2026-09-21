<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReferenceColumnInInvoicesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('invoices', 'reference')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->string('reference')->nullable()->after('recurring_status');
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
        if (Schema::hasColumn('invoices', 'reference')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropColumn('reference');
            });
        }
    }
}
