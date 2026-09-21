<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateOrganizationPdfTemplatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('organization_pdf_templates', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('organization_id')->unsigned();
            $table->integer('general_pdf_template_id')->unsigned();
            $table->string('module', 100);
            $table->timestamp('active_from');
            $table->string('type'); //all, new, old
            $table->boolean('is_active')->default(0);
            $table->integer('created_by')->unsigned();
            $table->string('added_through')->nullable(); // user, system
            $table->string('platform_type')->default(config('constants.JSONIMS'));
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
            $table->foreign('general_pdf_template_id')->references('id')->on('general_pdf_templates')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('organization_pdf_templates');
    }
}
