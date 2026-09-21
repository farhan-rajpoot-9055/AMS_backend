<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCreditUtilizeTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('credit_utilize', function (Blueprint $table) {
            
            $table->increments('id');
            $table->integer( 'invoice_id' )->unsigned();
            $table->foreign('invoice_id')
                ->references( 'id')
                ->on( 'invoices');
            $table->integer( 'credit_note_id' )->unsigned();
            $table->foreign('credit_note_id')
                ->references( 'id')
                ->on( 'credit_notes');

            $table->double( 'used_credits' );
            $table->integer( 'sales_order_id' )->nullable();
            $table->dateTime( 'credit_utilize_date' );

            $table->string( 'status' )->nullable();
            $table->boolean('is_active')->default(1);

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
        Schema::dropIfExists('credit_utilize');
    }
}
