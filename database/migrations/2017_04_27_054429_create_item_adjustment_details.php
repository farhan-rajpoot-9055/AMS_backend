<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateItemAdjustmentDetails extends Migration
{

    public function up()
    {
      Schema::create( 'item_adjustment_details', function ( Blueprint $table ) {
        $table->increments( 'id' )->unsigned();

        $table->integer( 'item_adjustment_id' )->unsigned();
        $table->foreign( 'item_adjustment_id' )->references( 'id' )->on( 'item_adjustments' );

        $table->integer( 'item_id' )->unsigned();
        $table->foreign( 'item_id' )->references( 'id' )->on( 'items' );

        $table->double( 'amount' );

        $table->integer( 'created_by' )->unsigned();
        $table->foreign( 'created_by' )->references( 'id' )->on( 'users' );

        $table->integer( 'organization_id' )->unsigned();
        $table->foreign( 'organization_id' )->references( 'id' )->on( 'organizations' )
              ->onDelete( 'cascade' );

        $table->timestamps();
        $table->softDeletes();
      });
    }

    public function down()
    {
      Schema::dropIfExists( 'item_adjustment_details' );
    }
}
