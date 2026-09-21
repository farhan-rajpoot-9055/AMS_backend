<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateInvoicesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('invoices', function (Blueprint $table) {

            $table->increments('id');
            $table->integer('sales_order_id')->unsigned();
            $table->foreign('sales_order_id')
                  ->references('id')
                  ->on('sales_orders');
            $table->string('invoice_no');
            $table->enum('status', ['draft', 'paid', 'partially paid', 'sent', 'void']);
            $table->dateTime('invoice_date');
            $table->dateTime('due_date');
            $table->double('discount_transaction_level')->nullable();
            $table->enum('discount_level', ['item', 'transaction'])->nullable();
            $table->enum('discount_type', ['amount', 'percent'])->nullable();

            $table->json('billing_address')->nullable();
            $table->json('shipping_address')->nullable();

            $table->integer('billing_address_id')->unsigned()->nullable();
            $table->integer('shipping_address_id')->unsigned()->nullable();
            // $table->dateTime('terms');
            $table->double('shipping_charge')->nullable();
            $table->double('adjustment')->nullable();
            $table->double('total');
            $table->double('payment_due');
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(1);

            $table->integer('currency_id')->unsigned();
            $table->foreign('currency_id')->references('id')->on('currencies');

            $table->integer('customer_id')->unsigned(); // Contact type need to be customer
            $table->foreign('customer_id')
                ->references('id')
                ->on('contacts');
            $table->integer('warehouse_id')->unsigned();
            $table->foreign('warehouse_id')
                ->references('id')
                ->on('warehouses');
            $table->integer('created_by')->unsigned();
            $table->foreign('created_by')->references('id')->on('users');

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
        Schema::dropIfExists('invoices');
    }
}
