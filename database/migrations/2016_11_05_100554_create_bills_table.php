<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateBillsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('bills')) {
            Schema::create('bills', function (Blueprint $table) {
                $table->increments('id');
                $table->string('bill_no');
                $table->enum('status', ['draft', 'open', 'overdue', 'paid', 'partially paid', 'void']);
                $table->dateTime('bill_date');
                $table->dateTime('due_date');
                $table->double('adjustment')->default(0)->nullable();
                $table->double('balance_due');
                $table->double('total');
                $table->enum('discount_type', ['amount', 'percent'])->nullable();
                $table->double('discount_transaction_level')->nullable();
                $table->text('note')->nullable();
                $table->integer('billing_address_id')->unsigned()->nullable();
                $table->json('billing_address')->nullable();
                $table->integer('purchase_order_id')->unsigned();
                $table->foreign('purchase_order_id')->references('id')->on('purchase_orders');
                $table->boolean('is_billed_from_receive')->default(0);
                $table->boolean('is_active');
                $table->integer('currency_id')->unsigned();
                $table->foreign('currency_id')->references('id')->on('currencies');
                $table->integer('warehouse_id')->unsigned()->nullable();
                $table->foreign('warehouse_id')->references('id')->on('warehouses');
                $table->integer('vendor_id')->unsigned();
                $table->foreign('vendor_id')->references('id')->on('contacts');
                $table->integer('created_by')->unsigned();
                $table->foreign('created_by')->references('id')->on('users');
                $table->integer('organization_id')->unsigned();
                $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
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
        if(config('app.ims_books_shared_db') == true){
            $isSharedDb = CheckSharedDatabase('\App\Models\Bill\Bill');
            if($isSharedDb == false){
                Schema::dropIfExists('bills');
            }
        }else{
            Schema::dropIfExists('bills');
        }
    }
}
