<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAccountGroupsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('account_groups')) {
            Schema::create('account_groups', function (Blueprint $table) {
                $table->increments('id')->unsigned();
                $table->string('name');
                $table->enum('type', ['sales', 'purchase']);
                $table->boolean('is_active');

                $table->integer('created_by')->unsigned();
                $table->foreign('created_by')
                    ->references('id')
                    ->on('users');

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
        if(config('app.ims_books_shared_db') == true) {
            $isSharedDb = CheckSharedDatabase('\App\Models\Account\AccountGroup');
            if ($isSharedDb == false) {
                Schema::dropIfExists('account_groups');
            }
        }else{
            Schema::dropIfExists('account_groups');
        }
    }
}
