<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateInvoiceTermsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
            Schema::create('invoice_terms', function (Blueprint $table) {
                $table->increments('id');
                $table->json('terms');
                $table->integer('created_by')->unsigned();
                $table->foreign('created_by')
                    ->references('id')
                    ->on('users')
                    ->onDelete('cascade');
                $table->integer('organization_id')->unsigned();
                $table->foreign('organization_id')
                    ->references('id')
                    ->on('organizations')
                ->onDelete('cascade');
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
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('invoice_terms');
        Schema::enableForeignKeyConstraints();
    }
}
//2018_01_02_060218_create_invoice_terms_table