<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAccountsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();

        if (!Schema::hasColumn('accounts', 'admin_account_id')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->integer('admin_account_id')->unsigned()->nullable()->after('account_group_id');
                $table->foreign('admin_account_id')->references('id')->on('admin_accounts')->onDelete('cascade');
            });
        }
        if (!Schema::hasColumn('accounts', 'account_category_id')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->integer('account_category_id')->nullable()->unsigned()->after('admin_account_id');
                $table->foreign('account_category_id')->references('id')->on('account_categories')->onDelete('cascade');
            });
        }
        if (!Schema::hasColumn('accounts', 'account_type_id')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->integer('account_type_id')->nullable()->unsigned()->after('account_category_id');
                $table->foreign('account_type_id')->references('id')->on('account_types')->onDelete('cascade');
            });
        }
        if (!Schema::hasColumn('accounts', 'account_subtype_id')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->integer('account_subtype_id')->nullable()->unsigned()->after('account_type_id');
                $table->foreign('account_subtype_id')->references('id')->on('account_sub_types')->onDelete('cascade');
            });
        }
        if (!Schema::hasColumn('accounts', 'account_no')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->string('account_no')->nullable()->after('account_subtype_id');
            });
        }
        if (!Schema::hasColumn('accounts', 'description')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->string('description')->nullable()->after('account_no');
            });
        }
        if (!Schema::hasColumn('accounts', 'bank_account_no')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->string('bank_account_no')->nullable()->after('description');
            });
        }
        if (!Schema::hasColumn('accounts', 'is_sub_account')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->boolean('is_sub_account')->default(false)->after('bank_account_no');
            });
        }
        if (!Schema::hasColumn('accounts', 'parent_account_id')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->integer('parent_account_id')->nullable()->after('is_sub_account');
            });
        }
        if (!Schema::hasColumn('accounts', 'tax_id')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->integer('tax_id')->unsigned()->nullable()->after('parent_account_id');
                $table->foreign('tax_id')->references('id')->on('taxes')->onDelete('cascade');
            });
        }
        if (!Schema::hasColumn('accounts', 'original_cost')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->string('original_cost')->default(0)->after('tax_id');
            });
        }
        if (!Schema::hasColumn('accounts', 'original_cost_date')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->timestamp('original_cost_date')->nullable()->after('original_cost');
            });
        }
        if (!Schema::hasColumn('accounts', 'account_opening_date')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->timestamp('account_opening_date')->nullable()->after('original_cost_date');
            });
        }

        if (!Schema::hasColumn('accounts', 'is_default')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->boolean('is_default')->default(false)->after('account_opening_date');
            });
        }
        if (!Schema::hasColumn('accounts', 'can_rename')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->boolean('can_rename')->default(false)->after('is_default');
            });
        }
        if (!Schema::hasColumn('accounts', 'can_change_type_subtype')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->boolean('can_change_type_subtype')->default(false)->after('can_rename');
            });
        }
        if (!Schema::hasColumn('accounts', 'account_level')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->integer('account_level')->nullable()->default(1)->after('can_change_type_subtype');
            });
        }
        if (!Schema::hasColumn('accounts', 'can_create_another_account')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->boolean('can_create_another_account')->default(false)->after('account_level');
            });
        }
        if (!Schema::hasColumn('accounts', 'can_be_deactivated')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->boolean('can_be_deactivated')->default(false)->after('can_create_another_account');
            });
        }
        if (!Schema::hasColumn('accounts', 'is_depreciation_asset')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->boolean('is_depreciation_asset')->default(false)->after('can_be_deactivated');
            });
        }
        if (!Schema::hasColumn('accounts', 'depreciation_amount')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->string('depreciation_amount')->default(0)->after('is_depreciation_asset');
            });
        }
        if (!Schema::hasColumn('accounts', 'depreciation_date')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->timestamp('depreciation_date')->nullable()->after('depreciation_amount');
            });
        }
        if (!Schema::hasColumn('accounts', 'balance')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->string('balance')->default(0)->after('depreciation_date');
            });
        }
        if (!Schema::hasColumn('accounts', 'balance_date')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->timestamp('balance_date')->nullable()->after('balance');
            });
        }
        if (!Schema::hasColumn('accounts', 'account_date')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->timestamp('account_date')->nullable()->after('balance_date');
            });
        }
        if (!Schema::hasColumn('accounts', 'is_active')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('organization_id');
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
        if (Schema::hasColumn('accounts', 'admin_account_id')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropForeign(['admin_account_id']);
                $table->dropColumn('admin_account_id');
            });
        }
        if (Schema::hasColumn('accounts', 'account_category_id')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropForeign(['account_category_id']);
                $table->dropColumn('account_category_id');
            });
        }
        if (Schema::hasColumn('accounts', 'account_type_id')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropForeign(['account_type_id']);
                $table->dropColumn('account_type_id');
            });
        }
        if (Schema::hasColumn('accounts', 'account_subtype_id')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropForeign(['account_subtype_id']);
                $table->dropColumn('account_subtype_id');
            });
        }
        if (Schema::hasColumn('accounts', 'account_no')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('account_no');
            });
        }
        if (Schema::hasColumn('accounts', 'description')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('description');
            });
        }
        if (Schema::hasColumn('accounts', 'bank_account_no')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('bank_account_no');
            });
        }
        if (Schema::hasColumn('accounts', 'is_sub_account')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('is_sub_account');
            });
        }
        if (Schema::hasColumn('accounts', 'parent_account_id')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('parent_account_id');
            });
        }
        if (Schema::hasColumn('accounts', 'default_tax_id')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropForeign(['default_tax_id']);
                $table->dropColumn('default_tax_id');
            });
        }
        if (Schema::hasColumn('accounts', 'original_cost')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('original_cost');
            });
        }
        if (Schema::hasColumn('accounts', 'original_cost_date')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('original_cost_date');
            });
        }
        if (Schema::hasColumn('accounts', 'account_opening_date')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('account_opening_date');
            });
        }
        if (Schema::hasColumn('accounts', 'is_default')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('is_default');
            });
        }
        if (Schema::hasColumn('accounts', 'can_rename')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('can_rename');
            });
        }
        if (Schema::hasColumn('accounts', 'can_change_type_subtype')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('can_change_type_subtype');
            });
        }
        if (Schema::hasColumn('accounts', 'account_level')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('account_level');
            });
        }
        if (Schema::hasColumn('accounts', 'can_create_another_account')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('can_create_another_account');
            });
        }
        if (Schema::hasColumn('accounts', 'can_be_deactivated')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('can_be_deactivated');
            });
        }
        if (Schema::hasColumn('accounts', 'is_depreciation_asset')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('is_depreciation_asset');
            });
        }
        if (Schema::hasColumn('accounts', 'depreciation_amount')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('depreciation_amount');
            });
        }
        if (Schema::hasColumn('accounts', 'depreciation_date')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('depreciation_date');
            });
        }
        if (Schema::hasColumn('accounts', 'balance')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('balance');
            });
        }
        if (Schema::hasColumn('accounts', 'balance_date')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('balance_date');
            });
        }
        if (Schema::hasColumn('accounts', 'account_date')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('account_date');
            });
        }
        if (Schema::hasColumn('accounts', 'is_active')){
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
             }
    }
}
