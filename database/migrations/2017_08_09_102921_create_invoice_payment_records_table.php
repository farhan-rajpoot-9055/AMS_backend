<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateInvoicePaymentRecordsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('invoice_payment_records', function (Blueprint $table) {
            
            $table->increments('id');
            $table->integer( 'invoice_id' )->unsigned();
            $table->foreign('invoice_id')
                  ->references( 'id')
                  ->on( 'invoices');

            $table->double( 'payment_made' );
            $table->dateTime( 'payment_date' );
            $table->string( 'payment_mode' )->nullable();
            $table->string( 'reference' )->nullable();
            $table->text( 'note' )->nullable();
            $table->boolean('is_active');

            $table->integer('currency_id')->unsigned();
            $table->foreign('currency_id')->references('id')->on('currencies');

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

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('invoice_payment_records');
    }
}
