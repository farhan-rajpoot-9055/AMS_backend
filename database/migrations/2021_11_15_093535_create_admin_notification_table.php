<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAdminNotificationTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('admin_notification', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id')->nullable();
            $table->integer('admin_id')->nullable();
            $table->string('title')->nullable();
            $table->longText('body')->nullable();
            $table->string('type')->nullable(); //['Single', 'Multiple', 'Group']
            $table->boolean('read_status')->default(true);//['Read'=>0, 'Unread'=>1]
//            $table->boolean('admin_read_status')->default(true);//['Read'=>0, 'Unread'=>1]
            $table->boolean('view_status')->default(true);//['view_Read'=>0, 'view_unread'=>1]
            $table->integer('webhook_id')->nullable();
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
        Schema::dropIfExists('admin_notification');
    }
}
