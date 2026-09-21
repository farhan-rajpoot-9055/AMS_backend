<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAccountCategoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('account_categories', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->boolean('debit')->default(false);
            $table->boolean('balance_sheet')->default(false);
            $table->boolean('bank_account')->default(false);
            $table->string('description')->nullable();
            $table->integer('organization_id')->nullable();
            $table->boolean('is_active')->default(1);
            $table->boolean('is_deleteable')->default(false);
            $table->integer('created_by')->nullable();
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
        Schema::dropIfExists('account_categories');
    }
}
