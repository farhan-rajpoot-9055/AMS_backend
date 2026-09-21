<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use App\Models\User;

class CreateForgetPasswordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('forget_passwords')) {
            Schema::create('forget_passwords', function (Blueprint $table) {
                $table->increments('id');
                $table->string('email');
                $table->string('code')->nullable();
                $table->dateTime('expire_at');
                $table->boolean('used')->default(1);
                $table->timestamps();
                $table->softDeletes();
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
        Schema::drop('forget_passwords');
    }
}
