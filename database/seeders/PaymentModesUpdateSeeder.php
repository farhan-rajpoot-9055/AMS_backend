<?php

namespace Database\Seeders;

use App\Models\PaymentMode;
use Illuminate\Database\Seeder;

class PaymentModesUpdateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $chequePaymentModes = PaymentMode::where('name','Check')->get();

        foreach ($chequePaymentModes as $chequePaymentMode){
            $chequePaymentMode->update(['name' => 'Cheque']);
        }

        $directDebitPaymentModes = PaymentMode::where('name','Direct Deposit')->get();

        foreach ($directDebitPaymentModes as $directDebitPaymentMode){
            $directDebitPaymentMode->update(['name' => 'Direct Debit']);
        }
    }
}
