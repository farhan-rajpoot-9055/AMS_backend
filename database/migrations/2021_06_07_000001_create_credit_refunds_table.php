<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCreditRefundsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('credit_refunds', function (Blueprint $table) {
            
            $table->increments('id');
            $table->integer( 'credit_note_id' )->unsigned();
            $table->foreign('credit_note_id')
                  ->references( 'id')
                  ->on( 'credit_notes');

            $table->double( 'refund_credits' );
            $table->dateTime( 'refund_date' );
            $table->string( 'refund_mode' )->nullable();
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
        Schema::dropIfExists('credit_refunds');
    }
}
