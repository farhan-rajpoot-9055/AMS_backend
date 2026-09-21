<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateImportExportLogsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('import_export_logs', function (Blueprint $table) {
            $table->increments('id');
            $table->string('type',50);
            $table->string('module',50);
            $table->dateTime('start_time');
            $table->dateTime('end_time')->nullable();
            $table->integer('total_records')->default(0);
            $table->string('description')->nullable();
            $table->integer('created_by');
            $table->integer('organization_id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('import_export_logs');
    }
}
