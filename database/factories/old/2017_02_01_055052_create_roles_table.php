<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use App\Models\Role;

class CreateRolesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
//        Schema::create('roles', function (Blueprint $table) {
//            $table->increments('id');
//            $table->string('name');
//            $table->enum('type', ['super admin', 'sales'])->nullable();
//            $table->json('permissions');
//            $table->integer('created_by')->unsigned()->nullable();
//            $table->foreign('created_by')->references('id')->on('users');
//            $table->integer('organization_id')->unsigned()->nullable();
//            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
//            $table->timestamps();
//            $table->softDeletes();
//        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
//        Schema::dropIfExists('roles');
    }

}