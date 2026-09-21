<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterColumnsInEstimatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        Schema::table('estimates', function (Blueprint $table) {
            if (Schema::hasColumn('estimates','status')){
                DB::statement('ALTER TABLE estimates MODIFY status ENUM("draft", "sent", "accepted", "rejected", "closed", "expired", "pending", "re_sent")');
            }
            if (Schema::hasColumn('estimates','order_date')){
                $table->renameColumn('order_date', 'estimate_date');
            }
            if (Schema::hasColumn('estimates','expected_shipment_date')){
                $table->renameColumn('expected_shipment_date', 'expiry_date');
            }
            if (!Schema::hasColumn('estimates','customer_email')){
                $table->string('customer_email')->nullable()->after('display_name');
            }
            if (!Schema::hasColumn('estimates','payment_term_name')){
                $table->string('payment_term_name')->nullable()->after('organization_id');
            }
            if (!Schema::hasColumn('estimates','payment_term_value')){
                $table->string('payment_term_value')->nullable()->after('payment_term_name');
            }
            if (!Schema::hasColumn('estimates','modified')){
                $table->string('modified')->default('original')->after('payment_term_value');
            }
            if (!Schema::hasColumn('estimates','modified_version')){
                $table->integer('modified_version')->default(0)->after('modified');
            }
            if (!Schema::hasColumn('estimates','estimate_accept_date')){
                $table->integer('estimate_accept_date')->nullable()->after('modified_version');
            }
        });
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
        Schema::table('estimates', function (Blueprint $table) {
            if (Schema::hasColumn('estimates','status')){
                DB::statement('ALTER TABLE estimates MODIFY status ENUM("canceled", "closed", "confirmed", "draft", "onhold" , "void", "sect", "accepted", "invoices", "expired")');
            }
            if (Schema::hasColumn('estimates','estimate_date')){
                $table->renameColumn('estimate_date', 'order_date');
            }
            if (Schema::hasColumn('estimates','expiry_date')){
                $table->renameColumn('expiry_date', 'expected_shipment_date');
            }
            if (Schema::hasColumn('estimates','customer_email')){
                $table->dropColumn('customer_email');
            }
            if (Schema::hasColumn('estimates','payment_term_name')){
                $table->dropColumn('payment_term_name');
            }
            if (Schema::hasColumn('estimates','payment_term_value')){
                $table->dropColumn('payment_term_value');
            }
            if (Schema::hasColumn('estimates','modified')){
                $table->dropColumn('modified');
            }
            if (Schema::hasColumn('estimates','modified_version')){
                $table->dropColumn('modified_version');
            }
            if (Schema::hasColumn('estimates','estimate_accept_date')){
                $table->dropColumn('estimate_accept_date');
            }
        });
        Schema::enableForeignKeyConstraints();
    }
}
