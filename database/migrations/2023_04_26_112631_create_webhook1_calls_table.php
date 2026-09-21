<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateWebhook1CallsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('webhook_calls')) {
            Schema::create('webhook_calls', function (Blueprint $table) {
                $table->bigIncrements('id');

                $table->string('name');
                $table->text('payload')->nullable();
                $table->text('exception')->nullable();

                $table->timestamps();
            });
        }
    }

    public function down()
    {
        if (!Schema::hasTable('webhook_calls')) {
            Schema::dropIfExists('webhook_calls');
        }
    }
}
