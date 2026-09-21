<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAdminAccountsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('admin_accounts', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('account_category_id')->unsigned();
                $table->foreign('account_category_id')->references('id')->on('account_categories')->onDelete('cascade');
            $table->integer('account_type_id')->unsigned();
            $table->foreign('account_type_id')->references('id')->on('account_types')->onDelete('cascade');
            $table->integer('account_subtype_id')->unsigned();
                $table->foreign('account_subtype_id')->references('id')->on('account_sub_types')->onDelete('cascade');
            $table->string('account_title');
            $table->string('description')->nullable();
            $table->boolean('is_default')->default(true);
            $table->boolean('can_rename')->default(false);
            $table->boolean('is_sub_account')->default(false);
            $table->integer('parent_account_id')->nullable();
            $table->boolean('common_account')->default(false);
            $table->integer('account_level')->nullable();
            $table->boolean('is_active')->default(1);
            $table->boolean('is_deleteable')->default(false);
            $table->integer('created_by')->nullable();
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
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('admin_accounts');
        Schema::enableForeignKeyConstraints();
    }
}
