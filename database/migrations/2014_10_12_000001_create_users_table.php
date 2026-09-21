<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use App\Models\User;

class CreateUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->string('email')->unique();
                $table->string('password')->nullable();
                $table->dateTime('confirm_token_date')->nullable();
                $table->enum('user_status', ['confirmed', 'not confirmed'])->nullable();
                $table->string('confirm_token')->nullable();
                $table->string('phone')->nullable();
                $table->rememberToken();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // $users = Array
        // (
        //     Array('id' => '1','name' => 'rafat','email' => 'all@gmail.com','password' => 'asd123'),
        //     Array('id' => '2','name' => 'mehedi','email' => 'rap@gmail.com','password' => 'asd123')
            
        // );
       
        // foreach ($users as $value) {
        //     $row = new User;
        //     $row->id = $value['id'];
        //     $row->name = $value['name'];
        //     $row->email = $value['email'];
        //     $row->password = bcrypt($value['password']);
        //     // $row->type = $value['type'];
        //     // $row->company = $value['company'];
        //     $row->save();
        //     };
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::disableForeignKeyConstraints();
            Schema::dropIfExists('users');
        Schema::enableForeignKeyConstraints();
    }
}
