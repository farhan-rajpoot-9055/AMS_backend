<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBooksPlatformTypeFieldInBillsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('bills','platform_type')) {
            Schema::table('bills', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('is_active');
            });
        }
        if (!Schema::hasColumn('bill_item_details','platform_type')) {
            Schema::table('bill_item_details', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('is_active');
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
                $table->dropColumn('platform_type');
            });
            Schema::table('bill_item_details', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }
    }
}
