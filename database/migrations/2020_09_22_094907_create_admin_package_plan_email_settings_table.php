<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAdminPackagePlanEmailSettingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('admin_package_plan_email_settings', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('first_intimation_email')->nullable();
            $table->longText('first_intimation_email_content')->nullable();
            $table->integer('second_intimation_email')->nullable();
            $table->longText('second_intimation_email_content')->nullable();
            $table->integer('third_intimation_email')->nullable();
            $table->longText('third_intimation_email_content')->nullable();
            $table->integer('de_active_user')->nullable();
            $table->integer('preblock_intimation_email')->nullable();
            $table->longText('preblock_intimation_email_content')->nullable();
            $table->longText('blocked_intimation_email_content')->nullable();
            $table->integer('data_loss_email_intimation')->nullable();
            $table->longText('data_loss_email_intimation_content')->nullable();
            $table->integer('data_loss_approval_email')->nullable();
            $table->longText('data_loss_approval_email_content')->nullable();
            $table->integer('user_remove_interval')->default(20);
            $table->integer('permanently_user_removed_email')->nullable();
            $table->longText('permanently_user_removed_email_content')->nullable();
            $table->string('grace_time')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->tinyInteger('enabled')->default(1);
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
        Schema::dropIfExists('admin_package_plan_email_settings');
    }
}
