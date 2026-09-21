<?php

namespace App\Services\FIFOServices;

use App\Models\Contact\Contact;
use App\Models\Item\Item;

class ContactsFifoService
{

    /**
     * Create a Organization Package Plan
     *
     * @param array $data
     * @return mixed
     */
    public function update($organizationId,$package)
    {
        //echo 'contacts fifo org id: '. $organizationId;
        //echo "\r\n";
        $contacts = Contact::where(['organization_id' => $organizationId])->orderBy('created_at', 'asc')->get();
        //echo ' total contacts ' . count($contacts);
        //echo "\r\n";
        $count = 1;
        $limit = $package->contacts_limit;
        if($limit == null){
            return $contacts;
        }
        if(count($contacts) <= $limit) {
            return $contacts;
        }
        foreach ($contacts as $key=>$contact) {
            if($count <= $limit) {
                $count++;
            } else {
                $contact->is_active = 0;
                $contact->save();
            }
        }
        return $contacts;
    }

}
