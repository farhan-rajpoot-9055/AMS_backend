<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAttachmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('attachments')) {
            Schema::create('attachments', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('model', 50)->nullable(); // model like invoices or bills etc
                $table->string('attachment')->nullable();
                $table->string('attachment_type', 20)->nullable(); // attachment_type like image, pdf
                $table->string('file_name')->nullable();
                $table->integer('subject_id');
                $table->integer('organization_id');
                $table->integer('creator_id');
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
        Schema::dropIfExists('attachments');
    }
}
