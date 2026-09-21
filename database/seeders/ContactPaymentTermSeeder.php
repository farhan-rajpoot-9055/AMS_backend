<?php

namespace Database\Seeders;

use App\Models\Contact\Contact;
use Illuminate\Database\Seeder;

class ContactPaymentTermSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Contact::where('invoice_term_id', '=', 0)->withTrashed()->update(['invoice_term_id' => null]);
        Contact::where('payment_terms', '=', 0)->withTrashed()->update(['payment_terms' => null]);
        $paymentTermsContacts = Contact::whereNotNull('payment_terms')->withTrashed()->get();
        foreach ($paymentTermsContacts as $con){
            $paymentTerm = $con->payment_terms;
            $con->update([
                'invoice_term_id' => $paymentTerm,
                'payment_terms' => null
            ]);
        }
    }
}
