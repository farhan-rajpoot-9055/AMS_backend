<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAccountsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('accounts')) {
            Schema::create('accounts', function (Blueprint $table) {
                $table->increments('id');
                $table->string('title');
                $table->double('opening_balance');
                $table->double('current_balance');
                $table->boolean('is_active');
                $table->integer('account_group_id')->unsigned();

                $table->integer('created_by')->unsigned();
                $table->foreign('created_by')->references('id')->on('users');

                $table->integer('organization_id')->unsigned();
                $table->foreign('organization_id')
                    ->references('id')
                    ->on('organizations')
                    ->onDelete('cascade');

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
        if(config('app.ims_books_shared_db') == true){
            $isSharedDb = CheckSharedDatabase('\App\Models\Account\Account');
            if($isSharedDb == false){
                Schema::dropIfExists('accounts');
            }
        }else{
            Schema::dropIfExists('accounts');
        }
    }
}
