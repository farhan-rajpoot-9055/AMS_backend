<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Preference;

use Carbon\Carbon;
use DB;

class PreferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        /**
         * sales order preference
         */
        $saleOrder = Preference::where(['type' => 'salesorder'])->first();
        if(!$saleOrder) {
            DB::table('preferences')->insert([

                'type' => 'salesorder',
                'preferences' => json_encode(
                    [
                        "invoice" => true,
                        "shipment" => true
                    ]
                ),
                'created_by' => 1,
                'updated_by' => 1,
                'organization_id' => 1,
                'created_at' => '2017-10-11 03:44:25',
                'updated_at' => '2017-10-11 03:44:25',
                'deleted_at' => null
            ]);
        }

        /**
         * purchase order preference
         */
        $purchaseOrder = Preference::where(['type' => 'purchaseorder'])->first();
        if(!$purchaseOrder) {
            DB::table('preferences')->insert([

                'type' => 'purchaseorder',
                'preferences' => json_encode(
                    [
                        "bill" => true,
                        "receive" => true
                    ]
                ),
                'created_by' => 1,
                'updated_by' => 1,
                'organization_id' => 1,
                'created_at' => '2017-10-11 03:44:25',
                'updated_at' => '2017-10-11 03:44:25',
                'deleted_at' => null
            ]);
        }

        /**
         * stock preference
         */
        $stockTracking = Preference::where(['type' => 'stocktracking'])->first();
        if(!$stockTracking) {
            DB::table('preferences')->insert([

                'type' => 'stocktracking',
                'preferences' => json_encode(
                    [

                        "physical" => true,
                        "accounting" => false
                    ]
                ),
                'terms' => null,
                'created_by' => 1,
                'updated_by' => 1,
                'organization_id' => 1,
                'created_at' => '2017-10-11 04:44:25',
                'updated_at' => '2017-10-11 04:44:25',
                'deleted_at' => null
            ]);
        }

        /**
         * discount preference
         */
        $discount = Preference::where(['type' => 'discount'])->first();
        if(!$discount) {
            DB::table('preferences')->insert([

                'type' => 'discount',
                'preferences' => json_encode(
                    [
                        "no_discount" => true,
                        "at_transaction_level" => false,
                        "at_individual_item_level" => false
                    ]
                ),
                'terms' => null,
                'created_by' => 1,
                'updated_by' => 1,
                'organization_id' => 1,
                'created_at' => '2017-10-11 07:44:25',
                'updated_at' => '2017-10-11 07:44:25',
                'deleted_at' => null
            ]);
        }

        /**
         * invoice preference
         */
        $invoice = Preference::where(['type' => 'invoice'])->first();
        if(!$invoice) {
            DB::table('preferences')->insert([

                'type' => 'invoice',
                'preferences' => json_encode(
                    [
                        "display_invoice_status" => false
                    ]
                ),
                'terms' => null,
                'created_by' => 1,
                'updated_by' => 1,
                'organization_id' => 1,
                'created_at' => '2017-10-11 06:44:25',
                'updated_at' => '2017-10-11 06:44:25',
                'deleted_at' => null
            ]);
        }

        /**
         * estimates preference
         */
        $estimates = Preference::where(['type' => 'estimates'])->first();
        if(!$estimates) {
            DB::table('preferences')->insert([

                'type' => 'estimates',
                'preferences' => json_encode(
                    [
                        "expire_date" => 7
                    ]
                ),
                'terms' => null,
                'created_by' => 1,
                'updated_by' => 1,
                'organization_id' => 1,
                'created_at' => '2017-10-11 06:44:25',
                'updated_at' => '2017-10-11 06:44:25',
                'deleted_at' => null
            ]);
        }
    }

    
}
