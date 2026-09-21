<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use App\Models\Currency\Currency;

class CreateCurrenciesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('currency_code');
            $table->string('symbol');
            $table->double('exchange_rate');
            $table->integer('organization_id')->unsigned();
            $table->foreign('organization_id')
                  ->references('id')
                  ->on('organizations')
                  ->onDelete('cascade');
            $table->integer('created_by')
                  ->unsigned()
                  ->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // $json = File::get("database/data/currency.json");
        // $data = json_decode($json);
        // foreach ($data as $obj)
        // {
        //     Currency::create(array(
        //         'id'            => $obj->id,
        //         'name'          => $obj->name,
        //         'currencyCode'  => $obj->currencyCode,
        //         'symbol'        => $obj->symbol,
        //         'exchangeRate'  => $obj->exchangeRate,
        //         'orgId'         => $obj->orgId,
        //         'createdBy'     => $obj->createdBy
        //     ));
        // }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('currencies');
        Schema::enableForeignKeyConstraints();
    }
}
