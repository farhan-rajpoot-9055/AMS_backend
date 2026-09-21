<?php

namespace App\Services\FIFOEnableServices;

use App\Models\Contact\Contact;
use App\Models\Item\Item;

class ContactsFifoEnableService
{

    /**
     * Create a Organization Package Plan
     *
     * @param array $data
     * @return mixed
     */
    public function update($organizationId,$package)
    {
        $contacts = Contact::where(['organization_id' => $organizationId])->orderBy('created_at', 'asc')->get();
        foreach ($contacts as $key=>$contact) {
            if($contact->is_active == 0) {
                $contact->is_active = 1;
                $contact->save();
            }
        }

        return $contacts;
    }

}
