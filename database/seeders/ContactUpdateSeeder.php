<?php

namespace Database\Seeders;

use App\Models\Contact\Contact;
use Illuminate\Database\Seeder;

class ContactUpdateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        $contacts =Contact::where(function ($query) {
                $query->whereNull('email')

                    ->whereNull('work_phone')

                    ->whereNull('mobile')

                    ->whereNull('skype')

                    ->whereNull('instagram')

                    ->whereNull('facebook')

                    ->whereNull('twitter')

                    ->whereNull('note')

                    ->whereNull('designation')

                    ->whereNull('department')

                    ->whereNull('website')

                    ->whereNull('tax_payable')

                    ->whereNull('payment_terms')

                    ->whereNull('license_no')

                    ->whereNull('permit_no')

                    ->whereNull('work_phone_secondary')

                    ->whereNull('invoice_term_id')

                    ->whereNull('mobile_secondary')

                    ->whereNull('social_security_no')

                    ->whereNull('language')

                    ->whereNull('fax')

                    ->whereNull('other_contacts')

                    ->whereNull('account_no')

                    ->whereNull('billing_per_hour')

                    ->whereNull('track_payment')

                    ->whereNull('opening_balance')

                    ->whereNull('tax_exempt')

                    ->whereNull('reason_exemption')

                    ->whereNull('exemption_details')

                    ->whereNull('tax_rate');

            })

            ->get();


        foreach ($contacts as $contact) {
          
            $contact->update([
                "email" => "",
                "work_phone" => "",
                "mobile" => "",
                "skype" => "",
                "instagram" => "",
                "facebook" => "",
                "twitter" => "",
                "note" => "",
                "designation" => "",
                "department" => "",
                "website" => "",
                "tax_payable" => "",
                "payment_terms" => "",
                "license_no" => "",
                "permit_no" => "",
                "work_phone_secondary" => "",
                "invoice_term_id" => "",
                "mobile_secondary" => "",
                "social_security_no" => "",
                "language" => "",
                "fax" => "",
                "other_contacts" => "",
                "account_no" => "",
                "billing_per_hour" => "",
                "track_payment" => "",
                "opening_balance" => "",
                "tax_exempt" => "",
                "reason_exemption" => "",
                "exemption_details" => "",
                "tax_rate" => ""
            ]);
        }
    }
}
