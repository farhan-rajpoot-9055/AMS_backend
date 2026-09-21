<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAccountTypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('account_types', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('account_category_id')->unsigned();
            $table->foreign('account_category_id')->references('id')->on('account_categories')->onDelete('cascade');
            $table->string('name');
            $table->integer('basic_account_type_id')->unsigned()->nullable();
            $table->foreign('basic_account_type_id')->references('id')->on('basic_account_types')->onDelete('cascade');
            //['bank_accounts', 'accounts_receivable', 'depreciable_assets', 'liabilities_other_than_credit_cards_and_accounts_payable', 'accounts_payable', 'other']
            $table->enum('non_profit', ['true', 'false', 'both'])->nullable();
            $table->boolean('depreciable_assets')->default(false);
            $table->boolean('has_opening_balance')->default(false);
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(1);
            $table->boolean('is_deleteable')->default(false);
            $table->integer('created_by')->nullable();
            $table->integer('organization_id')->nullable();
            $table->string('platform_type')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('account_types');
    }
}
